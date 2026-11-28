<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class AdminNotifications {
 public static function pendingCancellations():int {
  return DB::table('order_requests')->where('kind','cancel')->where('status','requested')->count();
 }
}
