<?php
// CLI launch audit: reads configuration/counts and probes routing; no payments,
// refunds, emails, products or customer records are created or changed.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root='/home/u112743126/domains/minitz.shop/public_html/application';
if(realpath($root)!==$root||!is_file($root.'/vendor/autoload.php')){fwrite(STDERR,"Hostinger application missing.\n");exit(1);}
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,URL};
try{
 echo "MINITZ HOSTED LAUNCH AUDIT\n";
 echo 'MODE: '.(str_starts_with((string)config('store.key_id'),'rzp_test_')?'TEST':(str_starts_with((string)config('store.key_id'),'rzp_live_')?'LIVE':'UNCONFIGURED')).PHP_EOL;
 echo 'PUBLIC GATE: '.(is_file(storage_path('private-preview-enabled'))&&!is_file(storage_path('public-store-enabled'))?'COMING SOON':'PUBLIC/OTHER').PHP_EOL;
 echo 'PAYMENTS: public flag '.(config('store.checkout_enabled')?'ON':'OFF').', private test flag '.(config('store.test_checkout_enabled')?'ON':'OFF').PHP_EOL;
 $s=DB::table('settings')->pluck('value','key');$missing=[];
 foreach(['support_email','policy_privacy','policy_terms','policy_shipping','policy_returns','policy_payment'] as $key)if(trim((string)($s[$key]??''))==='')$missing[]=$key;
 echo 'MISSING LIVE CHECKOUT CONTENT: '.($missing?implode(', ',$missing):'NONE (manual wording approval still needed)').PHP_EOL;
 $products=DB::table('products')->where('active',true)->get();$samples=0;$missingImages=0;
 foreach($products as $p){if(str_starts_with($p->sku,'MZ-DEMO-')||str_starts_with($p->sku,'MZ-CHECKOUT-TEST-')||stripos($p->description,'sample')!==false)$samples++;if(!$p->image&&$p->slug!=='everyday-garam-masala')$missingImages++;}
 echo 'CATALOGUE: active '.count($products).', sample/test records '.$samples.', missing cover '.$missingImages.PHP_EOL;
 echo 'MAIL: '.(config('mail.default')==='smtp'?'SMTP':'NOT SMTP').PHP_EOL;
 echo 'OUTBOX COUNTS: '.DB::table('order_notifications')->select('status',DB::raw('count(*) as count'))->groupBy('status')->get()->toJson().PHP_EOL;
 echo 'REFUND COUNTS: '.DB::table('order_refunds')->select('status',DB::raw('count(*) as count'))->groupBy('status')->get()->toJson().PHP_EOL;
 $heartbeat=storage_path('framework/minitz-worker-last-run.json');echo 'WORKER HEARTBEAT AGE SECONDS: '.(is_file($heartbeat)?max(0,time()-filemtime($heartbeat)):'MISSING').PHP_EOL;
 $token=DB::table('orders')->orderByDesc('id')->value('token');$exists=(bool)$token;$token=$token?:'00000000-0000-4000-8000-000000000000';$routingPass=true;
 foreach(['minitz.in','minitz.shop'] as $domain){
  URL::forceRootUrl('https://'.$domain);URL::forceScheme('https');
  $url=URL::temporarySignedRoute('payment.return',now()->addMinutes(5),['token'=>$token]);
  $c=curl_init($url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false]);$reply=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);unset($reply);
  $ok=$status===($exists?303:404);$routingPass=$routingPass&&$ok;
  echo ($ok?'PASS':'FAIL').' FULL HTTP CALLBACK '.$domain.': '.$status.' (no payment submitted)'.PHP_EOL;
 }
 URL::forceRootUrl(null);URL::forceScheme(null);
 echo "NOT VERIFIED BY THIS AUDIT: actual new payment completion, customer inbox receipt, actual sandbox refund, physical delivery, policy approval.\n";
 if(!$routingPass)exit(1);
}catch(Throwable $e){fwrite(STDERR,"Audit could not complete. No secrets displayed. Check the private application log.\n");exit(1);}
