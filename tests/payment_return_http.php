<?php
require __DIR__.'/../application/vendor/autoload.php';$app=require __DIR__.'/../application/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local'))throw new RuntimeException('Local tests only.');
use Illuminate\Support\Facades\{DB,Http,URL};
use Illuminate\Http\Request;
config(['app.debug'=>false,'session.driver'=>'array','store.demo'=>false,'store.key_id'=>'rzp_test_fixture','store.key_secret'=>'http-callback-fixture']);Http::preventStrayRequests();
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);DB::beginTransaction();
try{
 $token=(string)Illuminate\Support\Str::uuid();$provider='order_httpreturn';$paymentId='pay_httpreturn';
 $id=DB::table('orders')->insertGetId(['token'=>$token,'checkout_token'=>(string)Illuminate\Support\Str::uuid(),'name'=>'HTTP return audit','email'=>'httpreturn@example.test','phone'=>'9990000000','address'=>'Sample only','items'=>'[]','subtotal'=>1000,'total'=>1000,'status'=>'awaiting_payment','payment_order_id'=>$provider,'inventory_reserved'=>1,'created_at'=>now(),'updated_at'=>now()]);
 $url=URL::temporarySignedRoute('payment.return',now()->addHour(),['token'=>$token]);
 $data=['razorpay_order_id'=>$provider,'razorpay_payment_id'=>$paymentId,'razorpay_signature'=>hash_hmac('sha256',$provider.'|'.$paymentId,'http-callback-fixture')];
 $providerPayment=['id'=>$paymentId,'order_id'=>$provider,'amount'=>1000,'currency'=>'INR','status'=>'captured'];$outage=false;
 Http::fake(['api.razorpay.com/v1/payments/*'=>function()use(&$providerPayment,&$outage){return $outage?Http::response([],503):Http::response($providerPayment);}]);
 $send=function($url,$payload,$status)use($kernel){$request=Request::create($url,'POST',$payload);$response=$kernel->handle($request);if($response->getStatusCode()!==$status)throw new RuntimeException('Full HTTP callback expected '.$status.', got '.$response->getStatusCode());foreach($response->headers->getCookies() as $cookie)if(in_array($cookie->getName(),['minitz_session','XSRF-TOKEN']))throw new RuntimeException('Stateless callback replaced session cookies.');return $response;};
 $send($url,array_replace($data,['razorpay_signature'=>'invalid']),422);
 $send(str_replace('signature=','signature=bad',$url),$data,403);
 $send($url,array_replace($data,['razorpay_signature'=>str_repeat('0',64)]),403);
 $outage=true;$send($url,$data,303);if(DB::table('orders')->find($id)->status!=='awaiting_payment')throw new RuntimeException('Provider outage marked order paid.');$outage=false;
 $providerPayment['amount']=1;$send($url,$data,422);$providerPayment['amount']=1000;
 $response=$send($url,$data,303);$send($url,$data,303);
 if(DB::table('orders')->find($id)->status!=='paid')throw new RuntimeException('Full HTTP payment not recorded.');
 $complete=$kernel->handle(Request::create($response->headers->get('Location')));
 if($complete->getStatusCode()!==302||!str_ends_with($complete->headers->get('Location'),'/orders/'.$token))throw new RuntimeException('Receipt continuation failed.');
 $badComplete=$kernel->handle(Request::create(str_replace('signature=','signature=bad',$response->headers->get('Location'))));if($badComplete->getStatusCode()!==403)throw new RuntimeException('Unsigned receipt continuation accepted.');
 // Signed email links must work across browsers during private preview too,
 // without granting access to the rest of the storefront.
 $gate=storage_path('private-preview-enabled');$hadGate=is_file($gate);$public=storage_path('public-store-enabled');$hadPublic=is_file($public);
 $gateContents=$hadGate?file_get_contents($gate):null;$publicContents=$hadPublic?file_get_contents($public):null;
 try{
  touch($gate);if($hadPublic)unlink($public);
  $emailUrl=URL::temporarySignedRoute('order.email-access',now()->addHour(),['token'=>$token]);
  $emailResponse=$kernel->handle(Request::create($emailUrl));if($emailResponse->getStatusCode()!==302||!str_ends_with($emailResponse->headers->get('Location'),'/orders/'.$token))throw new RuntimeException('Private signed email receipt blocked.');
  $tampered=$kernel->handle(Request::create(str_replace('signature=','signature=bad',$emailUrl)));if($tampered->getStatusCode()!==403)throw new RuntimeException('Tampered email receipt accepted.');
 }finally{if($hadGate)file_put_contents($gate,$gateContents);else unlink($gate);if($hadPublic)file_put_contents($public,$publicContents);}
 echo "PASS full HTTP callback: no session/CSRF-cookie 500, signed payment 303 return, malformed/forged/mismatched requests rejected, outage remains unpaid, same-site receipt continuation.\n";
}finally{DB::rollBack();}
