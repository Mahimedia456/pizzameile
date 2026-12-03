<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\{Carbon,Str};
use Tests\TestCase;
class CommunicationTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void {parent::setUp();$this->seed();}
 private function user(string $role='customer',string $email='pm10@example.test'):User{$u=User::create(['name'=>'Test','email'=>$email,'password'=>'testPass123456']);$u->forceFill(['role'=>$role,'email_verified_at'=>now()])->save();return $u;}
 public function test_inbox_is_private_and_order_replay_does_not_duplicate():void {
  $this->travelTo(Carbon::parse('2026-12-03 18:30:00','Europe/Berlin'));$this->getJson('/api/v1/notifications')->assertUnauthorized();$u=$this->user();$token=$u->createToken('test')->plainTextToken;
  $cart=['mode'=>'pickup','items'=>[['product_id'=>'25','size'=>1,'quantity'=>1]],'idempotency_key'=>(string)Str::uuid(),'payment_method'=>'cash'];
  $id=$this->withToken($token)->postJson('/api/v1/orders',$cart)->assertCreated()->json('public_id');$this->postJson('/api/v1/orders',$cart)->assertOk();$this->assertDatabaseCount('order_notifications',1);
  $note=$this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.order_id',$id)->assertJsonPath('data.0.status','received')->json('data.0.id');
  $this->postJson('/api/v1/notifications/'.$note.'/read')->assertNoContent();$this->assertNotNull(DB::table('order_notifications')->where('id',$note)->value('read_at'));
  $this->app['auth']->forgetGuards();$other=$this->user('customer','other@example.test');$this->withToken($other->createToken('test')->plainTextToken)->getJson('/api/v1/notifications')->assertJsonCount(0,'data');$this->postJson('/api/v1/notifications/'.$note.'/read')->assertNotFound();
 }
 public function test_admin_alert_receipt_and_status_event():void {
  $this->travelTo(Carbon::parse('2026-12-03 18:30:00','Europe/Berlin'));$u=$this->user();$id=(string)Str::uuid();$oid=DB::table('orders')->insertGetId(['user_id'=>$u->id,'public_id'=>$id,'idempotency_key'=>(string)Str::uuid(),'request_hash'=>str_repeat('a',64),'mode'=>'pickup','status'=>'received','payment_method'=>'cash','payment_status'=>'unpaid','subtotal_cents'=>1300,'discount_cents'=>130,'total_cents'=>1170,'customer_snapshot'=>json_encode(['name'=>'Test']),'is_demo'=>true,'created_at'=>now(),'updated_at'=>now()]);
  $this->get('/admin/order-alerts')->assertRedirect(route('admin.login'));$this->actingAs($u,'web')->get('/admin/orders/'.$id.'/receipt')->assertForbidden();$admin=$this->user('admin','admin@example.test');$this->actingAs($admin,'web')->getJson('/admin/order-alerts')->assertOk()->assertJsonPath('latest_id',$oid)->assertJsonPath('pending',1);
  $this->get('/admin/orders/'.$id.'/receipt')->assertOk()->assertSee('KÜCHENBON')->assertSee('TEST');$this->post('/admin/orders/'.$id.'/status',['status'=>'confirmed'])->assertRedirect();$this->assertDatabaseHas('order_notifications',['order_id'=>$oid,'user_id'=>$u->id,'status'=>'confirmed']);$this->getJson('/admin/order-alerts')->assertJsonPath('pending',0);
 }
 public function test_payment_flags_and_mail_templates():void {
  $this->getJson('/api/v1/payment-methods')->assertOk()->assertJsonPath('methods.0.available',true)->assertJsonPath('methods.1.available',false)->assertJsonPath('methods.2.available',false);
  $html=view('emails.code',['code'=>'123456','purpose'=>'reset'])->render();$this->assertStringContainsString('123456',$html);$this->assertStringContainsString('Passwort zurücksetzen',$html);
 }
}
