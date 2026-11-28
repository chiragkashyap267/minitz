<?php
require __DIR__.'/../application/vendor/autoload.php';
$app=require __DIR__.'/../application/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local'))throw new RuntimeException('Local tests only.');
use App\Services\CheckoutAvailability as A;
use Illuminate\Support\Facades\{DB,Http};
Http::preventStrayRequests();
$originalStorage=storage_path();$originalRequest=request();
$tmp=sys_get_temp_dir().'/minitz-test-checkout-'.bin2hex(random_bytes(6));mkdir($tmp);$app->useStoragePath($tmp);
$request=Illuminate\Http\Request::create('/checkout');$session=new Illuminate\Session\Store('qa',new Illuminate\Session\ArraySessionHandler(120));$request->setLaravelSession($session);$app->instance('request',$request);
DB::beginTransaction();
try {
 config(['store.demo'=>false,'store.checkout_enabled'=>false,'store.test_checkout_enabled'=>true,'store.key_id'=>'rzp_test_fixture','store.key_secret'=>'fixture','store.webhook_secret'=>'fixture']);
 foreach(['policy_privacy','policy_terms','policy_shipping','policy_returns','policy_payment'] as $key)DB::table('settings')->updateOrInsert(compact('key'),['value'=>'']);
 touch($tmp.'/private-preview-enabled');
 if(A::available())throw new RuntimeException('Visitor could use private test checkout.');
 $session->put('admin_authenticated',true);if(!A::available()||!A::privateTest())throw new RuntimeException('Admin test checkout was unavailable.');
 config(['store.key_id'=>'rzp_live_fixture']);if(A::available())throw new RuntimeException('Live keys accepted for private test activation.');
 config(['store.key_id'=>'rzp_test_fixture','store.webhook_secret'=>null]);if(A::available())throw new RuntimeException('Missing webhook secret accepted.');
 config(['store.webhook_secret'=>'fixture']);touch($tmp.'/public-store-enabled');if(A::available())throw new RuntimeException('Test checkout exposed on public storefront.');unlink($tmp.'/public-store-enabled');
 unlink($tmp.'/private-preview-enabled');if(A::available())throw new RuntimeException('Missing private gate accepted.');touch($tmp.'/private-preview-enabled');
 config(['store.test_checkout_enabled'=>false]);if(A::available())throw new RuntimeException('Disabled test flag ignored.');
 echo "PASS private admin test checkout, test-key guard, required webhook, public gate, explicit activation; no provider requests made.\n";
}finally{DB::rollBack();foreach(['private-preview-enabled','public-store-enabled'] as $f)if(is_file($tmp.'/'.$f))unlink($tmp.'/'.$f);rmdir($tmp);$app->useStoragePath($originalStorage);$app->instance('request',$originalRequest);}
