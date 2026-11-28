<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  $current=DB::table('settings')->where('key','support_email')->value('value');
  if(in_array(strtolower(trim((string)$current)),['','customercare@zappak.in'],true))DB::table('settings')->updateOrInsert(['key'=>'support_email'],['value'=>'customercare@minitz.in']);
 }
 public function down():void { /* Preserve the business support address. */ }
};
