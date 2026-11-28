<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root='/home/u112743126/domains/minitz.shop/public_html/application';
if(realpath($root)!==$root||!is_file($root.'/.env')||!is_file($root.'/vendor/autoload.php')){fwrite(STDERR,"Configured Hostinger application missing.\n");exit(1);}
umask(0077);require $root.'/vendor/autoload.php';
try{
 $input=json_decode(stream_get_contents(STDIN),true,16,JSON_THROW_ON_ERROR);
 $id=$input['RAZORPAY_KEY_ID']??'';$secret=$input['RAZORPAY_KEY_SECRET']??'';$webhook=$input['RAZORPAY_WEBHOOK_SECRET']??'';
 if(!is_string($id)||!preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/D',$id)||!is_string($secret)||$secret===''||preg_match('/[\r\n\x00]/',$secret)||!is_string($webhook)||preg_match('/[\r\n\x00]/',$webhook))throw new RuntimeException('Invalid configuration.');
 $values=['RAZORPAY_KEY_ID'=>$id,'RAZORPAY_KEY_SECRET'=>$secret,'STORE_CHECKOUT_ENABLED'=>'false'];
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
 echo 'Razorpay keys installed privately. Mode: '.(str_starts_with($id,'rzp_test_')?'TEST':'LIVE').PHP_EOL;
 echo 'Webhook secret configured: '.(!empty($parsed['RAZORPAY_WEBHOOK_SECRET'])?'YES':'NO').PHP_EOL;
 echo "Checkout remains disabled. Coming Soon and all visibility markers preserved.\n";
}catch(Throwable $e){fwrite(STDERR,"Razorpay setup did not complete. No credentials were displayed. Check private configuration and retry.\n");exit(1);}
