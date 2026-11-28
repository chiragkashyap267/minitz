<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
Artisan::command('minitz:demo-customer',function(){
 if(!app()->environment('local')||!config('store.demo')){$this->error('Local preview mode only.');return 1;}
 \Illuminate\Support\Facades\DB::table('customers')->updateOrInsert(['email'=>'cook@minitz.test'],['name'=>'Sample Cook','password'=>Hash::make('Minitz-Cook-2026!'),'created_at'=>now(),'updated_at'=>now()]);
 foreach([['KITCHEN10','percentage',1000],['LITTLE50','flat',5000]] as [$code,$type,$value])\Illuminate\Support\Facades\DB::table('coupons')->insertOrIgnore(['code'=>$code,'type'=>$type,'value'=>$value,'minimum'=>0,'usage_limit'=>1000,'per_customer_limit'=>50,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
 foreach(['The first little bite','Sunday at their table','A weeknight little win','Made with a little love'] as $title)if(!\Illuminate\Support\Facades\DB::table('testimonials')->where('title',$title)->exists())\Illuminate\Support\Facades\DB::table('testimonials')->insert(['title'=>$title,'caption'=>'Your kitchen story will go here.','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
 $this->info('Local sample customer, two coupons and video placeholders are ready.');
});
Artisan::command('minitz:admin',function(){
 $email=$this->ask('Admin email');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)) {$this->error('A valid email is required.');return 1;}
 $password=$this->secret('Admin password at least 12 characters');
 if(strlen($password??'')<12){$this->error('Password must be at least 12 characters.');return 1;}
 $path=base_path('.env');$env=file_get_contents($path);
 foreach(['ADMIN_EMAIL'=>$email,'ADMIN_PASSWORD_HASH'=>Hash::make($password)] as $key=>$value){
  $line=$key."='".$value."'";
  $env=preg_match('/^'.$key.'=/m',$env)?preg_replace('/^'.$key.'=.*$/m',addcslashes($line,'\\$'),$env):$env."\n".$line;
 }
 file_put_contents($path,$env);$this->info('Admin configured. Run php artisan config:clear if configuration is cached.');
});
Artisan::command('minitz:ready',function(){
 if(!config('app.key')){$this->error('Generate an application key first.');return 1;}
 try { \Illuminate\Support\Facades\DB::table('products')->count(); } catch(\Throwable $e){$this->error('Configure the database and run migrations first.');return 1;}
 if(!config('store.admin_email')||!config('store.admin_hash')){$this->error('Configure your own admin with php artisan minitz:admin first.');return 1;}
 if(!config('store.demo')&&config('store.checkout_enabled')){
  $settings=\Illuminate\Support\Facades\DB::table('settings')->pluck('value','key');
  foreach(['support_email','policy_privacy','policy_terms','policy_shipping','policy_returns','policy_payment'] as $key)if(empty($settings[$key])){$this->error('Approved policies and support contact are required before live mode.');return 1;}
  if(!config('store.key_id')||!config('store.key_secret')||!config('store.webhook_secret')){$this->error('Complete Razorpay configuration before live mode.');return 1;}
 }
 file_put_contents(storage_path('installed'),now()->toIso8601String());$this->info('Application enabled. Preview mode: '.(config('store.demo')?'yes':'no'));
});

Artisan::command('minitz:work {--limit=30}',function(){
 $limit=max(1,min(100,(int)$this->option('limit')));
 $lock=fopen(storage_path('framework/minitz-worker.lock'),'c');
 if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){$this->info('Another worker is active.');return 0;}
 try{$expiry=\App\Services\PaymentGateway::expire($limit);$refunds=\App\Services\PaymentGateway::processRefunds($limit);$mail=\App\Services\OrderNotifications::deliver($limit);$summary=compact('expiry','refunds','mail');file_put_contents(storage_path('framework/minitz-worker-last-run.json'),json_encode(['at'=>now()->toIso8601String()]+$summary),LOCK_EX);$this->line(json_encode($summary));}
 finally{flock($lock,LOCK_UN);fclose($lock);}
});

// Explicit owner SSH setup; existing merchant products are preserved.
Artisan::command('minitz:test-product',function(){
 if(!config('store.test_checkout_enabled')||!str_starts_with((string)config('store.key_id'),'rzp_test_')||!is_file(storage_path('private-preview-enabled'))||is_file(storage_path('public-store-enabled'))){$this->error('Private Razorpay test setup required.');return 1;}
 $sku='MZ-CHECKOUT-TEST-01';$slug='artisanal-garam-masala-test-pack';
 if(\Illuminate\Support\Facades\DB::table('products')->where('sku',$sku)->exists()){$this->info('Checkout test product already exists; current edits preserved.');return 0;}
 if(\Illuminate\Support\Facades\DB::table('products')->where('slug',$slug)->exists()){$this->error('Product URL is in use; existing product preserved.');return 1;}
 \Illuminate\Support\Facades\DB::transaction(function()use($sku,$slug){
  $now=now();
  \Illuminate\Support\Facades\DB::table('product_categories')->insertOrIgnore(['name'=>'Spice blends','slug'=>'spice-blends','created_at'=>$now,'updated_at'=>$now]);
  \Illuminate\Support\Facades\DB::table('products')->insert(['name'=>'Artisanal Garam Masala - Test Pack','slug'=>$slug,'sku'=>$sku,'category'=>'Spice blends','price'=>1000,'compare_price'=>null,'weight'=>'50 g','description'=>'A little kitchen magic for your next meal.','ingredients'=>'Refer to the pack label for the complete ingredient list.','allergens'=>'Refer to the pack label for allergen information.','colour'=>'orange','image'=>'assets/brand/garam-masala.png','stock'=>50,'active'=>true,'is_bestseller'=>false,'featured_rank'=>0,'created_at'=>$now,'updated_at'=>$now]);
 });
 $this->info('Added editable checkout test product: /shop/artisanal-garam-masala-test-pack (INR 10).');
})->purpose('Add one editable product for owner sandbox acceptance testing');
