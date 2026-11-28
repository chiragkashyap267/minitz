<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class CheckoutAvailability {
 public static function privateTest():bool {
  return (bool)config('store.test_checkout_enabled')
   && !config('store.demo')
   && str_starts_with((string)config('store.key_id'),'rzp_test_')
   && (bool)config('store.key_secret') && (bool)config('store.webhook_secret')
   && is_file(storage_path('private-preview-enabled'))
   && !is_file(storage_path('public-store-enabled'))
   && request()->hasSession() && (bool)request()->session()->get('admin_authenticated');
 }
 public static function available():bool {
  if(config('store.demo'))return true;
  if(!config('store.key_id')||!config('store.key_secret')||!config('store.webhook_secret'))return false;
  if(self::privateTest())return true;
  // Test payments are available only inside the authenticated private preview.
  if(str_starts_with((string)config('store.key_id'),'rzp_test_')||!config('store.checkout_enabled'))return false;
  $s=DB::table('settings')->whereIn('key',['support_email','policy_privacy','policy_terms','policy_shipping','policy_returns','policy_payment'])->pluck('value','key');
  foreach(['support_email','policy_privacy','policy_terms','policy_shipping','policy_returns','policy_payment'] as $key)if(trim((string)($s[$key]??''))==='')return false;
  return true;
 }
}
