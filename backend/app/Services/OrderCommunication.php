<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Mail,Log};
class OrderCommunication {
 public static function label(string $status):string {return match($status){'received'=>'Bestellung eingegangen','confirmed'=>'Bestellung bestätigt','preparing'=>'In Zubereitung','ready'=>'Abholbereit','out_for_delivery'=>'Unterwegs','completed'=>'Abgeschlossen','cancelled'=>'Storniert','rejected'=>'Abgelehnt',default=>'Bestellstatus aktualisiert'};}
 // Called inside the order transaction so the inbox never describes a rolled-back order.
 public function record(object $order):void {DB::table('order_notifications')->insertOrIgnore(['user_id'=>$order->user_id,'order_id'=>$order->id,'status'=>$order->status,'created_at'=>now(),'updated_at'=>now()]);}
 // Optional local test mail, after commit. A mail outage must not undo a saved order.
 public function email(object $order):void {
  if(!config('pizzameile.order_test_mail') || !app()->environment(['local','testing']) || !(bool)$order->is_demo)return;
  $customer=json_decode($order->customer_snapshot,true)??[];$email=$customer['email']??null;
  if(!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL))return;
  try {Mail::send('emails.order',['order'=>$order,'title'=>self::label($order->status),'items'=>DB::table('order_items')->where('order_id',$order->id)->get()],fn($m)=>$m->to($email)->subject('Pizza Meile – TEST: '.self::label($order->status)));}
  catch(\Throwable $e){Log::warning('PM10 test order email failed',['order_id'=>$order->public_id,'exception'=>get_class($e)]);}
 }
}
