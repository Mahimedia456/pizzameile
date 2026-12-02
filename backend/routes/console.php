<?php
use Illuminate\Support\Facades\{Artisan,DB};
Artisan::command('pm:setup',function(){
 if(!app()->environment('local') || config('database.default')!=='mysql' || !empty(config('database.connections.mysql.url')) || DB::connection()->getDatabaseName()!=='pizzameile_local' || config('database.connections.mysql.host')!=='127.0.0.1' || config('database.connections.mysql.username')!=='pizzameile_app' || (int)config('database.connections.mysql.port')!==3306){$this->error('Expected local MySQL pizzameile_local on 127.0.0.1:3306 with pizzameile_app. Refusing migration.');return 1;}
 if(DB::selectOne('SELECT DATABASE() AS name')->name!=='pizzameile_local'){$this->error('Unexpected connected database.');return 1;}
 $result=$this->call('migrate');if($result!==0)return $result;
 $result=$this->call('db:seed');if($result!==0)return $result;
 foreach(['categories','products','product_variants'] as $table)$this->info($table.': '.DB::table($table)->count());
 return 0;
})->purpose('Non-destructive local Pizza Meile setup');
