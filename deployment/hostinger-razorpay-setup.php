<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root='/home/u112743126/domains/minitz.shop/public_html/application';
if(realpath($root)!==$root||!is_file($root.'/.env')||!is_file($root.'/vendor/autoload.php')){fwrite(STDERR,"Configured Hostinger application missing.\n");exit(1);}
umask(0077);require $root.'/vendor/autoload.php';
try{
 $input=json_decode(stream_get_contents(STDIN),true,16,JSON_THROW_ON_ERROR);
 $id=$input['RAZORPAY_KEY_ID']??'';$secret=$input['RAZORPAY_KEY_SECRET']??'';$webhook=$input['RAZORPAY_WEBHOOK_SECRET']??'';
 if(!is_string($id)||!preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/D',$id)||!is_string($secret)||$secret===''||preg_match('/[\r\n\x00]/',$secret)||!is_string($webhook)||preg_match('/[\r\n\x00]/',$webhook))throw new RuntimeException('Invalid configuration.');
 $enableTest=($input['ENABLE_PRIVATE_TEST_CHECKOUT']??false)===true;
 if($enableTest&&(!str_starts_with($id,'rzp_test_')||$webhook===''))throw new RuntimeException('Test keys and webhook secret required.');
 if($enableTest&&(!is_file($root.'/storage/private-preview-enabled')||is_file($root.'/storage/public-store-enabled')))throw new RuntimeException('Private preview required.');
 if($enableTest){
  if(!function_exists('curl_init'))throw new RuntimeException('API validation unavailable.');
  $curl=curl_init('https://api.razorpay.com/v1/payments?count=1');
  curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>$id.':'.$secret,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false]);
  $reply=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);unset($reply);
  if($status!==200)throw new RuntimeException('Test API authentication failed.');
 }
 $values=['RAZORPAY_KEY_ID'=>$id,'RAZORPAY_KEY_SECRET'=>$secret,'STORE_CHECKOUT_ENABLED'=>'false','STORE_TEST_CHECKOUT_ENABLED'=>'false'];
 if($enableTest){$values['STORE_DEMO']='false';$values['STORE_TEST_CHECKOUT_ENABLED']='true';}
 if($webhook!=='')$values['RAZORPAY_WEBHOOK_SECRET']=$webhook;
 $path=$root.'/.env';$env=file_get_contents($path);
 foreach($values as $key=>$value){
  $line=$key.'="'.str_replace(['\\','"','$'],['\\\\','\\"','\\$'],$value).'"';$pattern='/^'.preg_quote($key,'/').'=[^\r\n]*$/m';
  $env=preg_match($pattern,$env)?preg_replace_callback($pattern,fn()=>$line,$env):rtrim($env)."\n".$line."\n";
 }
 $parsed=Dotenv\Dotenv::parse($env);
 foreach($values as $key=>$value)if(($parsed[$key]??null)!==$value)throw new RuntimeException('Encoding check failed.');
 $backup=$path.'.before-razorpay-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(4));
 if(!copy($path,$backup))throw new RuntimeException('Backup failed.');chmod($backup,0600);
 $tmp=$path.'.razorpay-'.bin2hex(random_bytes(8));
 if(file_put_contents($tmp,$env,LOCK_EX)===false)throw new RuntimeException('Write failed.');chmod($tmp,0600);
 if(!rename($tmp,$path))throw new RuntimeException('Replace failed.');
 chdir($root);$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
 Illuminate\Support\Facades\Artisan::call('config:clear');
 if($enableTest){
  echo "Razorpay TEST API authentication verified.\n";
  $probeBody=json_encode(['event'=>'minitz.test.connection','payload'=>[]],JSON_THROW_ON_ERROR);
  $probe=function(string $signature)use($probeBody):array{
   $c=curl_init('https://minitz.in/payments/webhook');
   curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$probeBody,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Razorpay-Signature: '.$signature],CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false]);
   $body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$code,is_string($body)?json_decode($body,true):null];
  };
  [$validCode,$validBody]=$probe(hash_hmac('sha256',$probeBody,$webhook));
  [$invalidCode]=$probe(str_repeat('0',64));
  if($validCode!==200||($validBody['received']??null)!==true||$invalidCode!==403){
   // Keep failed activation closed, while preserving the configured credentials.
   $closed=preg_replace('/^STORE_TEST_CHECKOUT_ENABLED=[^\r\n]*$/m','STORE_TEST_CHECKOUT_ENABLED="false"',file_get_contents($path));
   $closedTmp=$path.'.test-closed-'.bin2hex(random_bytes(8));file_put_contents($closedTmp,$closed,LOCK_EX);chmod($closedTmp,0600);rename($closedTmp,$path);
   Illuminate\Support\Facades\Artisan::call('config:clear');
   throw new RuntimeException('Webhook validation failed; private checkout closed.');
  }
  echo "PASS hosted webhook accepts valid signatures and rejects invalid signatures.\n";
  if(Illuminate\Support\Facades\Artisan::call('minitz:test-product')!==0)throw new RuntimeException('Test product setup failed.');
  echo Illuminate\Support\Facades\Artisan::output();
 }
 echo 'Razorpay keys installed privately. Mode: '.(str_starts_with($id,'rzp_test_')?'TEST':'LIVE').PHP_EOL;
 echo 'Webhook secret configured: '.(!empty($parsed['RAZORPAY_WEBHOOK_SECRET'])?'YES':'NO').PHP_EOL;
 echo $enableTest?"Private TEST checkout enabled for admin preview only. Public Coming Soon preserved.\n":"Checkout remains disabled. Coming Soon and all visibility markers preserved.\n";
}catch(Throwable $e){fwrite(STDERR,"Razorpay setup did not complete. No credentials were displayed. Check private configuration and retry.\n");exit(1);}
