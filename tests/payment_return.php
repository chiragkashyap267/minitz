<?php
require __DIR__.'/../application/vendor/autoload.php';$app=require __DIR__.'/../application/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local'))throw new RuntimeException('Local tests only.');
use Illuminate\Support\Facades\{DB,Http,URL};
use Illuminate\Http\Request;
use App\Http\Controllers\PaymentReturnController;
Http::preventStrayRequests();config(['store.demo'=>false,'store.key_id'=>'rzp_test_fixture','store.key_secret'=>'callback-fixture']);DB::beginTransaction();
try {
 $token=(string)Illuminate\Support\Str::uuid();$provider='order_returnfixture';
 $id=DB::table('orders')->insertGetId(['token'=>$token,'checkout_token'=>(string)Illuminate\Support\Str::uuid(),'name'=>'Return QA','email'=>'return@example.test','phone'=>'9990000000','address'=>'Sample only','items'=>'[]','subtotal'=>1000,'total'=>1000,'status'=>'awaiting_payment','payment_order_id'=>$provider,'inventory_reserved'=>1,'created_at'=>now(),'updated_at'=>now()]);
 URL::forceRootUrl('https://minitz.shop');URL::forceScheme('https');
 $url=URL::temporarySignedRoute('payment.return',now()->addHour(),['token'=>$token]);
 if(parse_url($url,PHP_URL_HOST)!=='minitz.shop')throw new RuntimeException('Callback domain changed.');
 $data=['razorpay_order_id'=>$provider,'razorpay_payment_id'=>'pay_returnfixture','razorpay_signature'=>hash_hmac('sha256',$provider.'|pay_returnfixture','callback-fixture')];
 $controller=new PaymentReturnController;
 $reject=function($url,$data)use($controller,$token){try{$controller->receive(Request::create($url,'POST',$data),$token);throw new RuntimeException('Invalid callback accepted.');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){if(!in_array($e->getStatusCode(),[403,422]))throw $e;}};
 $reject(str_replace('signature=','signature=bad',$url),$data);
 $reject($url,array_replace($data,['razorpay_signature'=>str_repeat('0',64)]));
 $providerPayment=['id'=>'pay_returnfixture','order_id'=>$provider,'amount'=>1000,'currency'=>'INR','status'=>'authorized'];Http::fake(['api.razorpay.com/v1/payments/pay_returnfixture'=>function()use(&$providerPayment){return Http::response($providerPayment);}]);
 $response=$controller->receive(Request::create($url,'POST',$data),$token);if($response->getStatusCode()!==303||DB::table('orders')->find($id)->status!=='awaiting_payment')throw new RuntimeException('Authorisation prematurely marked paid.');
 $providerPayment['amount']=1;$providerPayment['status']='captured';$reject($url,$data);
 $providerPayment['amount']=1000;
 $response=$controller->receive(Request::create($url,'POST',$data),$token);$controller->receive(Request::create($url,'POST',$data),$token);
 if(DB::table('orders')->find($id)->status!=='paid'||DB::table('order_notifications')->where('order_id',$id)->where('event','confirmed')->count()>1)throw new RuntimeException('Callback capture or dedupe failed.');
 $session=new Illuminate\Session\Store('qa',new Illuminate\Session\ArraySessionHandler(120));$session->put('admin_authenticated',true);
 $get=Request::create($response->getTargetUrl());$get->setLaravelSession($session);$done=$controller->complete($get,$token);
 if(!str_ends_with($done->getTargetUrl(),'/orders/'.$token)||!$session->get('admin_authenticated')||$session->get('payment_return_tokens')!==[$token])throw new RuntimeException('Receipt grant or session preservation failed.');
 $app->make(Illuminate\Contracts\Http\Kernel::class);
 $route=app('router')->getRoutes()->getByName('payment.return');$middleware=app('router')->gatherRouteMiddleware($route);
 if(in_array(Illuminate\Session\Middleware\StartSession::class,$middleware,true))throw new RuntimeException('Cross-site callback can replace session.');
 if(!in_array(Illuminate\Routing\Middleware\ValidateSignature::class,$middleware,true))throw new RuntimeException('Callback route signature protection missing.');
 echo "PASS stateless signed payment return, same-domain 303 redirect, invalid signatures/amounts rejected, authorised remains unpaid, duplicate captures safe, one-order receipt grant and admin session retained. No provider calls/emails.\n";
}finally{DB::rollBack();URL::forceRootUrl(null);URL::forceScheme(null);}
