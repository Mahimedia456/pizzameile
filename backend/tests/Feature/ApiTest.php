<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Tests\TestCase;
class ApiTest extends TestCase {
 use RefreshDatabase;
 protected function setUp(): void {parent::setUp();$this->seed();}
 private function customer(string $email='test@example.test'):User {$u=User::create(['name'=>'Test Kunde','email'=>$email,'password'=>'demoPass123']);$u->forceFill(['email_verified_at'=>now()])->save();return $u;}
 private function token(User $u):string{return $u->createToken('test')->plainTextToken;}
 private function cart():array{return ['mode'=>'pickup','items'=>[['product_id'=>'25','size'=>1,'extras'=>['Extra Käse'],'quantity'=>2]]];}
 public function test_catalog_and_reseed_are_correct():void{$this->assertDatabaseCount('categories',17);$this->assertDatabaseCount('products',228);$this->assertDatabaseCount('product_variants',492);$this->seed();$this->assertDatabaseCount('products',228);$this->getJson('/api/v1/menu')->assertOk()->assertJsonCount(228,'products');$this->getJson('/api/v1/menu?q=79a')->assertOk()->assertJsonPath('products.0.id','79a');}
 public function test_menu_number_and_text_search():void {
  $this->getJson('/api/v1/menu?q=25')->assertOk()->assertJsonCount(1,'products')->assertJsonPath('products.0.id','25');
  $this->getJson('/api/v1/menu?q=79A')->assertOk()->assertJsonCount(1,'products')->assertJsonPath('products.0.id','79a');
  $this->getJson('/api/v1/menu?q=79b')->assertOk()->assertJsonCount(1,'products')->assertJsonPath('products.0.id','79b');
  $this->getJson('/api/v1/menu?q=Margherita')->assertOk()->assertJsonCount(1,'products')->assertJsonPath('products.0.id','8');
  $this->getJson('/api/v1/menu?q=250%20mL')->assertOk()->assertJsonCount(4,'products');
  $this->getJson('/api/v1/menu?q=999999')->assertOk()->assertJsonCount(0,'products');
 }
 public function test_quote_recalculates_prices():void{$this->postJson('/api/v1/cart/quote',$this->cart())->assertOk()->assertJsonPath('subtotal_cents',2900)->assertJsonPath('discount_cents',290)->assertJsonPath('total_cents',2610);$cart=$this->cart();$cart['items'][0]['extras']=['not approved'];$this->postJson('/api/v1/cart/quote',$cart)->assertUnprocessable();$cart=$this->cart();$cart['mode']='delivery';$this->postJson('/api/v1/cart/quote',$cart)->assertOk()->assertJsonPath('checkout_allowed',false)->assertJsonPath('total_cents',null);}
 public function test_verified_login_and_private_routes():void{$u=$this->customer();$this->getJson('/api/v1/me')->assertUnauthorized();$token=$this->postJson('/api/v1/auth/login',['email'=>$u->email,'password'=>'demoPass123'])->assertOk()->json('token');$this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('email',$u->email)->assertJsonMissingPath('password');}
 public function test_registration_and_verification():void{$this->postJson('/api/v1/auth/register',['name'=>'Test','email'=>'new@example.test','password'=>'demoPass123','password_confirmation'=>'demoPass123'])->assertCreated();$u=User::where('email','new@example.test')->firstOrFail();$this->postJson('/api/v1/auth/login',['email'=>$u->email,'password'=>'demoPass123'])->assertForbidden();DB::table('verification_codes')->where('user_id',$u->id)->update(['hash'=>Hash::make('123456')]);$this->postJson('/api/v1/auth/verify',['email'=>$u->email,'code'=>'123456'])->assertOk();$this->assertNotNull($u->fresh()->email_verified_at);}
 public function test_order_idempotency_and_ownership():void{$this->travelTo(Carbon::parse('2026-12-03 18:30:00','Europe/Berlin'));$user=$this->customer();$token=$this->token($user);$payload=$this->cart()+['idempotency_key'=>(string)Str::uuid(),'payment_method'=>'cash'];$id=$this->withToken($token)->postJson('/api/v1/orders',$payload)->assertCreated()->assertJsonPath('is_demo',true)->json('public_id');$this->withToken($token)->postJson('/api/v1/orders',$payload)->assertOk()->assertJsonPath('public_id',$id)->assertJsonPath('is_demo',true);$this->assertDatabaseCount('orders',1);$this->withToken($token)->getJson('/api/v1/orders/'.$id)->assertOk()->assertJsonPath('is_demo',true);$this->withToken($token)->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.is_demo',true)->assertJsonPath('data.0.total_cents',2610);$this->app['auth']->forgetGuards();$other=$this->customer('other@example.test');$this->withToken($this->token($other))->getJson('/api/v1/orders/'.$id)->assertNotFound();}
 public function test_christmas_eve_closed():void{$this->travelTo(Carbon::parse('2026-12-24 18:00:00','Europe/Berlin'));$this->getJson('/api/v1/restaurant')->assertOk()->assertJsonPath('open',false);}
 public function test_order_rejects_changed_total():void{$this->travelTo(Carbon::parse('2026-12-03 18:30:00','Europe/Berlin'));$u=$this->customer();$payload=$this->cart()+['idempotency_key'=>(string)Str::uuid(),'payment_method'=>'cash','expected_total_cents'=>1];$this->withToken($this->token($u))->postJson('/api/v1/orders',$payload)->assertStatus(409);$this->assertDatabaseCount('orders',0);$payload['expected_total_cents']=2610;$this->postJson('/api/v1/orders',$payload)->assertCreated()->assertJsonPath('total_cents',2610);}
}
