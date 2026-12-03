<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('order_notifications',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('order_id')->constrained()->cascadeOnDelete();$t->string('status',40);$t->timestamp('read_at')->nullable();$t->timestamps();$t->unique(['order_id','status']);$t->index(['user_id','id']);});}
 public function down():void {Schema::dropIfExists('order_notifications');}
};
