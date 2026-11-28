<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,URL,Validator};
use App\Services\{PaymentGateway,OrderLifecycle};
class PaymentReturnController {
 public function receive(Request $request,string $token){
  abort_unless($request->hasValidSignature(),403);
  $order=DB::table('orders')->where('token',$token)->first();abort_unless($order,404);
  $validator=Validator::make($request->all(),['razorpay_order_id'=>'nullable|string|max:100','razorpay_payment_id'=>'nullable|string|max:100','razorpay_signature'=>'nullable|string|size:64']);
  abort_if($validator->fails(),422);$data=$validator->validated();
  if(!empty($data['razorpay_payment_id'])){
   abort_unless(!empty($data['razorpay_order_id'])&&!empty($data['razorpay_signature'])&&$order->payment_order_id===$data['razorpay_order_id']&&config('store.key_secret'),403);
   $expected=hash_hmac('sha256',$order->payment_order_id.'|'.$data['razorpay_payment_id'],config('store.key_secret'));
   abort_unless(hash_equals($expected,$data['razorpay_signature']),403);
   try{$payment=PaymentGateway::client()->get('https://api.razorpay.com/v1/payments/'.rawurlencode($data['razorpay_payment_id']))->throw()->json();}
   catch(\Throwable $e){\Illuminate\Support\Facades\Log::warning('Payment return provider check deferred',['order_id'=>$order->id,'exception'=>get_class($e)]);return $this->receipt($token);}
   abort_unless(($payment['id']??null)===$data['razorpay_payment_id']&&($payment['order_id']??null)===$order->payment_order_id&&(int)($payment['amount']??-1)===(int)$order->total&&($payment['currency']??null)==='INR',422);
   if(($payment['status']??null)==='captured')OrderLifecycle::capture($order->payment_order_id,$payment);
   // Authorised/pending payments stay unpaid until capture is confirmed by the provider.
  }
  // Cross-site POSTs can omit SameSite=Lax cookies. This stateless endpoint never
  // replaces the original session; a signed same-site GET resumes it instead.
  return $this->receipt($token);
 }
 private function receipt(string $token){
  return redirect()->to(URL::temporarySignedRoute('payment.complete',now()->addMinutes(30),['token'=>$token]),303)->header('Cache-Control','no-store, private')->header('Referrer-Policy','no-referrer');
 }
 public function complete(Request $request,string $token){
  abort_unless($request->hasValidSignature(),403);abort_unless(DB::table('orders')->where('token',$token)->exists(),404);
  foreach(['order_tokens','payment_return_tokens'] as $key){$tokens=$request->session()->get($key,[]);if(!in_array($token,$tokens,true))$tokens[]=$token;$request->session()->put($key,array_slice($tokens,-30));}
  return redirect('/orders/'.$token)->header('Cache-Control','no-store, private')->header('Referrer-Policy','no-referrer');
 }
}
