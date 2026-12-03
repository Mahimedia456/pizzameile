<?php
use Illuminate\Support\Facades\{DB,Route};
use Illuminate\Http\Request;
use App\Services\MenuService;
use App\Http\Controllers\{AuthController,CustomerController,OrderController,CommunicationController};
Route::prefix('v1')->middleware('throttle:120,1')->group(function(){
 Route::get('product-images/{file}',[\App\Http\Controllers\AdminLiveController::class,'image']);
 Route::get('payment-methods',[CommunicationController::class,'payments']);
 Route::get('health',function(){DB::select('SELECT 1');return ['status'=>'ok','service'=>'Pizza Meile','database'=>'connected'];});
 Route::get('menu',function(Request $r,MenuService $menu){$v=$r->validate(['category'=>'nullable|string|max:20','q'=>'nullable|string|max:100']);return $menu->menu($v['category']??null,$v['q']??null);});
 Route::get('restaurant',function(MenuService $menu){$rules=$menu->setting('rules');return ['rules'=>$rules,'open'=>$menu->open($rules)];});
 Route::post('cart/quote',[OrderController::class,'quote'])->middleware('throttle:30,1');
 Route::prefix('auth')->middleware('throttle:10,1')->group(function(){
  Route::post('register',[AuthController::class,'register'])->middleware('throttle:3,1');
  Route::post('login',[AuthController::class,'login']);
  Route::post('verify',[AuthController::class,'verify']);
  Route::post('resend',[AuthController::class,'resend'])->middleware('throttle:2,1');
  Route::post('forgot',[AuthController::class,'forgot'])->middleware('throttle:2,1');
  Route::post('reset',[AuthController::class,'reset']);
 });
 Route::middleware('auth:sanctum')->group(function(){
  Route::get('notifications',[CommunicationController::class,'inbox']);
  Route::post('notifications/{id}/read',[CommunicationController::class,'read'])->whereNumber('id');
  Route::post('auth/logout',[AuthController::class,'logout']);
  Route::get('me',[CustomerController::class,'me']);Route::patch('me',[CustomerController::class,'update']);
  Route::get('addresses',[CustomerController::class,'addresses']);Route::post('addresses',[CustomerController::class,'storeAddress']);Route::put('addresses/{id}',[CustomerController::class,'updateAddress'])->whereNumber('id');Route::delete('addresses/{id}',[CustomerController::class,'deleteAddress'])->whereNumber('id');
  Route::get('orders',[OrderController::class,'index']);Route::get('orders/{id}',[OrderController::class,'show'])->whereUuid('id');Route::post('orders',[OrderController::class,'store'])->middleware('throttle:10,1');
 });
});
