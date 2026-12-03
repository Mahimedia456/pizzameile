<?php
namespace App\Http\Controllers;
use App\Services\{MenuService,OrderCommunication};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OrderController {
 private function data(Request $r,bool $create=false): array {return $r->validate(['mode'=>'required|in:pickup,delivery','items'=>'required|array|min:1|max:50','items.*'=>'array:product_id,size,extras,choice,xxl,quantity','items.*.product_id'=>'required|string|max:20','items.*.size'=>'nullable|integer|min:0|max:3','items.*.extras'=>'sometimes|array|max:10','items.*.extras.*'=>'string|max:80','items.*.choice'=>'nullable|string|max:80','items.*.xxl'=>'sometimes|boolean','items.*.quantity'=>'required|integer|min:1|max:99']+($create?['idempotency_key'=>'required|uuid','payment_method'=>'required|in:cash','expected_total_cents'=>'sometimes|integer|min:0']:[]));}
 public function quote(Request $r,MenuService $menu){return $menu->quote($this->data($r));}
 public function store(Request $r,MenuService $menu){
  abort_unless(config('pizzameile.demo_orders') && app()->environment(['local','testing']),503,'Bestellungen noch nicht freigeschaltet.');$v=$this->data($r,true);$uid=$r->user()->id;$hash=hash('sha256',json_encode($v,JSON_THROW_ON_ERROR));
  $mailOrder=null;$response=DB::transaction(function()use($v,$uid,$hash,$menu,$r,&$mailOrder){DB::table('users')->where('id',$uid)->lockForUpdate()->first();$existing=DB::table('orders')->where('user_id',$uid)->where('idempotency_key',$v['idempotency_key'])->first();if($existing){abort_unless(hash_equals($existing->request_hash,$hash),409,'Bestellschlüssel bereits verwendet.');return response()->json($this->detail($existing));}
   $quote=$menu->quote($v);if(isset($v['expected_total_cents']) && $quote['total_cents']!==(int)$v['expected_total_cents'])abort(409,'Preis geändert. Bitte Warenkorb erneut prüfen.');abort_unless($quote['checkout_allowed'],422,'Bestellung nicht möglich: Öffnungszeiten oder Liefergebiet prüfen.');
   $id=DB::table('orders')->insertGetId(['user_id'=>$uid,'public_id'=>(string)Str::uuid(),'idempotency_key'=>$v['idempotency_key'],'request_hash'=>$hash,'mode'=>$v['mode'],'status'=>'received','payment_method'=>'cash','payment_status'=>'unpaid','subtotal_cents'=>$quote['subtotal_cents'],'discount_cents'=>$quote['discount_cents'],'total_cents'=>$quote['total_cents'],'customer_snapshot'=>json_encode($r->user()->only(['name','email','phone']),JSON_THROW_ON_ERROR),'is_demo'=>true,'created_at'=>now(),'updated_at'=>now()]);
   foreach($quote['items'] as $line){$line['options']=json_encode($line['options'],JSON_THROW_ON_ERROR);DB::table('order_items')->insert($line+['order_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}$order=DB::table('orders')->find($id);app(OrderCommunication::class)->record($order);$mailOrder=$order;return response()->json($this->detail($order),201);
  });
  if($response->getStatusCode()===201 && $mailOrder)app(OrderCommunication::class)->email($mailOrder);
  return $response;
 }
 private function query(Request $r){return DB::table('orders')->where('user_id',$r->user()->id);}
 private function summary(object $row): array {
  $summary=collect((array)$row)->only(['public_id','mode','status','payment_method','payment_status','subtotal_cents','discount_cents','total_cents','is_demo','created_at','updated_at'])->all();
  // Query Builder returns database scalars, not Eloquent model casts.
  $summary['is_demo']=(bool)$row->is_demo;
  foreach(['subtotal_cents','discount_cents','total_cents'] as $key){$summary[$key]=(int)$summary[$key];}
  return $summary;
 }
 private function detail(object $row): array {$items=DB::table('order_items')->where('order_id',$row->id)->get()->map(function($x){$x->options=json_decode($x->options,true);unset($x->order_id);return $x;});return $this->summary($row)+['items'=>$items];}
 public function index(Request $r){return $this->query($r)->orderByDesc('id')->paginate(20)->through(fn($x)=>$this->summary($x));}
 public function show(Request $r,string $id){$row=$this->query($r)->where('public_id',$id)->first();abort_unless($row,404);return $this->detail($row);}
}
