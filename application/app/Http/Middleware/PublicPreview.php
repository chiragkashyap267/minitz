<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class PublicPreview {
 public function handle(Request $request,Closure $next){
  if(is_file(storage_path('public-store-enabled'))||!is_file(storage_path('private-preview-enabled')))return $next($request);
  // These routes validate expiring application signatures themselves. A payment
  // return grants access to its one receipt, never an admin or general preview.
  if($request->is('payments/return/*')||$request->is('payments/complete/*')||$request->is('order-access/*'))return $next($request);
  $parts=explode('/',trim($request->path(),'/'));
  if(($parts[0]??'')==='orders'&&in_array($parts[1]??'',$request->session()->get('payment_return_tokens',[]),true)&&(count($parts)===2||(count($parts)===3&&$parts[2]==='request')))return $next($request);
  if(!$request->session()->get('admin_authenticated') && !$request->is('admin/login') && !$request->is('payments/webhook'))return response()->file(public_path('coming-soon.html'),['Content-Type'=>'text/html; charset=utf-8','Cache-Control'=>'no-store, private','X-Robots-Tag'=>'noindex, nofollow']);
  $response=$next($request);$response->headers->set('Cache-Control','no-store, private');$response->headers->set('X-Robots-Tag','noindex, nofollow');return $response;
 }
}
