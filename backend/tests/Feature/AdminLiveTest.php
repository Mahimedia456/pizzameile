<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;
class AdminLiveTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void {parent::setUp();$this->seed();}
 private function user(string $role='admin'):User {$u=User::create(['name'=>'PM08 '.$role,'email'=>$role.'@example.test','password'=>'demoPass123456']);$u->forceFill(['role'=>$role,'email_verified_at'=>now()])->save();return $u;}
 private function product():array{return ['name'=>'Pizza Meile Test','category_id'=>'cat-02','description'=>'Test','active'=>1,'prices'=>[1100,1400,2150,3650],'extras'=>[100,150,250,350]];}
 public function test_permissions_and_invalid_data():void {
  $this->post('/admin/products/25',$this->product())->assertRedirect(route('admin.login'));
  $this->actingAs($this->user('customer'),'web')->post('/admin/products/25',$this->product())->assertForbidden();
  $this->actingAs($this->user(),'web')->post('/admin/products/25',array_replace($this->product(),['prices'=>[100]]))->assertSessionHasErrors('prices');
  $this->assertDatabaseHas('product_variants',['product_id'=>'25','position'=>1,'price_cents'=>1300]);
 }
 public function test_price_changes_flow_to_menu_and_quote():void {
  $this->actingAs($this->user(),'web')->post('/admin/products/25',$this->product())->assertRedirect(route('admin.show','products'));
  $this->getJson('/api/v1/menu?q=25')->assertOk()->assertJsonCount(1,'products')->assertJsonPath('products.0.id','25')->assertJsonPath('products.0.prices.1',1400);
  $this->postJson('/api/v1/cart/quote',['mode'=>'pickup','items'=>[['product_id'=>'25','size'=>1,'quantity'=>2,'extras'=>['Extra Käse']]]])->assertOk()->assertJsonPath('subtotal_cents',3100)->assertJsonPath('total_cents',2790);
  $this->seed();$this->assertDatabaseHas('product_variants',['product_id'=>'25','position'=>1,'price_cents'=>1400]);
  $this->assertDatabaseHas('admin_activity',['entity'=>'product','entity_id'=>'25','action'=>'update']);
  $this->post('/admin/products/25',array_replace($this->product(),['active'=>0]))->assertRedirect();
  $this->assertDatabaseHas('products',['id'=>'25','active'=>0]);
  $this->getJson('/api/v1/menu?q=25')->assertOk()->assertJsonCount(0,'products');
  $this->postJson('/api/v1/cart/quote',['mode'=>'pickup','items'=>[['product_id'=>'25','size'=>1,'quantity'=>1]]])->assertUnprocessable()->assertJsonValidationErrors(['items.0']);
  $this->getJson('/api/v1/menu?q=250%20mL')->assertOk()->assertJsonCount(4,'products');
 }
 public function test_category_and_product_creation():void {
  $this->actingAs($this->user(),'web')->post('/admin/categories',['id'=>'pm08-test','name'=>'Test Kategorie','kind'=>'plain','active'=>1])->assertRedirect();
  $this->post('/admin/products',['id'=>'pm08-test','category_id'=>'pm08-test','name'=>'Test Artikel','active'=>1,'prices'=>[500],'extras'=>[0]])->assertRedirect();
  $this->getJson('/api/v1/menu?category=pm08-test')->assertOk()->assertJsonPath('products.0.id','pm08-test');
  $this->post('/admin/categories/pm08-test',['name'=>'Test Kategorie','kind'=>'plain','active'=>0])->assertRedirect();
  $this->getJson('/api/v1/menu?category=pm08-test')->assertJsonCount(0,'products');
 }
 public function test_raster_image_upload_and_public_read():void {
  Storage::fake('local');$this->actingAs($this->user(),'web')->post('/admin/products/25',$this->product()+['image'=>UploadedFile::fake()->image('pizza.png',40,40)])->assertRedirect();
  $url=DB::table('products')->where('id','25')->value('image_url');$this->assertStringStartsWith('/api/v1/product-images/',$url);Storage::disk('local')->assertExists('pm08-products/'.basename($url));$this->get($url)->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
  $this->post('/admin/products/25',$this->product()+['image'=>UploadedFile::fake()->create('bad.php',1)])->assertSessionHasErrors('image');
 }
 public function test_order_transition_and_snapshot_preservation():void {
  $admin=$this->user();$customer=$this->user('customer');$id=(string)Str::uuid();
  $oid=DB::table('orders')->insertGetId(['user_id'=>$customer->id,'public_id'=>$id,'idempotency_key'=>(string)Str::uuid(),'request_hash'=>str_repeat('a',64),'mode'=>'pickup','status'=>'received','payment_method'=>'cash','payment_status'=>'unpaid','subtotal_cents'=>1300,'discount_cents'=>130,'total_cents'=>1170,'customer_snapshot'=>json_encode(['name'=>'Testkunde']),'is_demo'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($admin,'web')->post('/admin/orders/'.$id.'/status',['status'=>'completed'])->assertSessionHasErrors('status');
  foreach(['confirmed','preparing','ready','completed'] as $status)$this->post('/admin/orders/'.$id.'/status',['status'=>$status])->assertRedirect();
  $this->assertDatabaseHas('orders',['id'=>$oid,'status'=>'completed','total_cents'=>1170,'payment_status'=>'unpaid']);$this->get('/admin/history')->assertOk()->assertSee($id);
  $this->assertDatabaseCount('admin_activity',4);
 }
 public function test_settings_change_quote():void {
  $r=json_decode(DB::table('restaurant_settings')->where('key','rules')->value('value'),true);$hours=[];foreach($r['weekly_hours'] as $i=>$h)$hours[$i]=['open'=>$h[0],'close'=>$h[1]];
  $this->actingAs($this->user(),'web')->post('/admin/settings',['restaurant'=>$r['restaurant'],'hours'=>$hours,'pickup_percent'=>5,'pickup_min'=>1000,'pasta_xxl'=>500])->assertRedirect();
  $this->getJson('/api/v1/restaurant')->assertJsonPath('rules.pickup.percent',5);
  $this->postJson('/api/v1/cart/quote',['mode'=>'pickup','items'=>[['product_id'=>'25','size'=>1,'quantity'=>2]]])->assertOk()->assertJsonPath('total_cents',2470);
 }
}
