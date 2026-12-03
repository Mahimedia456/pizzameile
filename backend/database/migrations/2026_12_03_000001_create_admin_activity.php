<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('admin_activity',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->restrictOnDelete();$t->string('action',60);$t->string('entity',30);$t->string('entity_id',80);$t->timestamp('created_at');});}
 public function down():void {Schema::dropIfExists('admin_activity');}
};
