<?php
namespace App\Http\Controllers;
use App\Services\OrderCommunication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CommunicationController {
 public function inbox(Request $r){return DB::table('order_notifications as n')->join('orders as o','n.order_id','=','o.id')->where('n.user_id',$r->user()->id)->select('n.id','n.status','n.read_at','n.created_at','o.public_id')->orderByDesc('n.id')->paginate(20)->through(fn($n)=>['id'=>(int)$n->id,'status'=>$n->status,'title'=>OrderCommunication::label($n->status),'order_id'=>$n->public_id,'read_at'=>$n->read_at,'created_at'=>$n->created_at]);}
 public function read(Request $r,int $id){$q=DB::table('order_notifications')->where('user_id',$r->user()->id)->where('id',$id);abort_unless($q->exists(),404);$q->whereNull('read_at')->update(['read_at'=>now(),'updated_at'=>now()]);return response()->noContent();}
 public function payments(){return ['currency'=>'EUR','methods'=>[['id'=>'cash','label'=>'Barzahlung (Testbetrieb)','available'=>config('pizzameile.demo_orders')&&app()->environment(['local','testing'])],['id'=>'stripe','label'=>'Kartenzahlung','available'=>false],['id'=>'paypal','label'=>'PayPal','available'=>false]]];}
 public function alerts(){return ['latest_id'=>(int)DB::table('orders')->max('id'),'pending'=>DB::table('orders')->where('status','received')->count()];}
 public function receipt(string $id){$order=DB::table('orders')->where('public_id',$id)->first();abort_unless($order,404);$items=DB::table('order_items')->where('order_id',$order->id)->get();return view('admin.receipt',compact('order','items'));}
}
