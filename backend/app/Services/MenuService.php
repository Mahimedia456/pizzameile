<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class MenuService {
 public function setting(string $key): mixed { $value=DB::table('restaurant_settings')->where('key',$key)->value('value'); abort_if($value===null,503,'Menü noch nicht eingerichtet.');return json_decode($value,true,512,JSON_THROW_ON_ERROR); }
 public function menu(?string $category=null,?string $search=null): array {
  $categories=DB::table('categories')->where('active',true)->orderBy('sort_order')->get();
  $query=DB::table('products as p')->join('categories as c','p.category_id','=','c.id')->where('p.active',true)->where('c.active',true)->select('p.*','c.name as category')->orderBy('p.sort_order');
  if($category!==null && $category!=='')$query->where('c.id',$category);
  $search=trim($search??'');
  if($search!==''){
   // Menu numbers (including 79a/79b) are exact identifiers, not text fragments.
   if(preg_match('/^[0-9]+[a-z]?$/iD',$search)===1){
    $query->where('p.id',strtolower($search));
   }else{
    $query->where(fn($q)=>$q->where('p.name','like','%'.$search.'%')->orWhere('p.description','like','%'.$search.'%')->orWhere('p.id',$search));
   }
  }
  $products=$query->get();$variants=DB::table('product_variants')->whereIn('product_id',$products->pluck('id'))->where('active',true)->orderBy('position')->get()->groupBy('product_id');
  $items=[];foreach($products as $p){$v=$variants->get($p->id,collect())->values();if($v->isEmpty())continue;$items[]=['id'=>$p->id,'name'=>$p->name,'category'=>$p->category,'category_id'=>$p->category_id,'description'=>$p->description,'kind'=>$p->kind,'prices'=>$v->pluck('price_cents')->map(fn($x)=>(int)$x)->all(),'variants'=>$v->map(fn($x)=>['id'=>$x->id,'position'=>(int)$x->position,'label'=>$x->label,'price_cents'=>(int)$x->price_cents,'extra_cents'=>(int)$x->extra_cents])->all(),'image_url'=>$p->image_url,'allergens'=>$p->allergens===null?null:json_decode($p->allergens,true),'additives'=>$p->additives===null?null:json_decode($p->additives,true)];}
  return ['schema_version'=>1,'currency'=>'EUR','price_unit'=>'cent','valid_from'=>$this->setting('valid_from'),'categories'=>$categories,'products'=>$items,'rules'=>$this->setting('rules')];
 }
 public function open(array $rules): bool { $now=now($rules['timezone']);if(in_array($now->format('m-d'),$rules['annual_closed_dates'],true))return false;$hours=$rules['weekly_hours'][$now->format('w')]??null;return $hours!==null && $now->format('H:i') >= $hours[0] && $now->format('H:i') < $hours[1]; }
 public function quote(array $input): array {
  $rules=$this->setting('rules');$lines=[];$subtotal=0;
  foreach($input['items'] as $i=>$item){
   $p=DB::table('products as p')->join('categories as c','p.category_id','=','c.id')->where('p.id',$item['product_id'])->where('p.active',true)->where('c.active',true)->select('p.*')->first();
   if(!$p)$this->invalid($i,'Artikel nicht verfügbar.');
   $position=$item['size']??0;$variant=DB::table('product_variants')->where('product_id',$p->id)->where('position',$position)->where('active',true)->first();
   if(!$variant)$this->invalid($i,'Größe nicht verfügbar.');
   $extras=$item['extras']??[];$choice=$item['choice']??null;$xxl=$item['xxl']??false;$options=[];$unit=(int)$variant->price_cents;
   if($p->kind==='pizza'){
    if($choice!==null || $xxl || count($extras)!==count(array_unique($extras)) || array_diff($extras,$rules['toppings']['options']))$this->invalid($i,'Ungültige Zutaten.');
    if($extras && !config('pizzameile.demo_orders'))$this->invalid($i,'Zusätzliche Zutaten noch nicht bestätigt.');
    $options=$extras;$unit+=count($extras)*(int)$variant->extra_cents;
   }else{
    if($extras || ($xxl && $p->kind!=='pasta'))$this->invalid($i,'Ungültige Auswahl.');
    $allowed=match($p->kind){'pasta'=>$rules['pasta_types'],'side'=>$rules['schnitzel_sides'],'salad'=>$rules['salad_dressings'],default=>[]};
    if($allowed){if(!in_array($choice,$allowed,true))$this->invalid($i,'Bitte eine gültige Auswahl treffen.');$options[]=$choice;}elseif($choice!==null)$this->invalid($i,'Keine Auswahl verfügbar.');
    if($xxl){$options[]='XXL';$unit+=(int)$rules['pasta_xxl_cents'];}
   }
   $line=$unit*$item['quantity'];$subtotal+=$line;$lines[]=['product_id'=>$p->id,'product_name'=>$p->name,'variant_label'=>$variant->label,'options'=>$options,'quantity'=>$item['quantity'],'unit_cents'=>$unit,'line_cents'=>$line];
  }
  $discount=$input['mode']==='pickup'&&$subtotal >= $rules['pickup']['min_subtotal_cents']?(int)round($subtotal*$rules['pickup']['percent']/100):0;
  $delivery=$input['mode']==='delivery';$demo=config('pizzameile.demo_orders');
  return ['currency'=>'EUR','items'=>$lines,'subtotal_cents'=>$subtotal,'discount_cents'=>$discount,'delivery_fee_cents'=>$delivery?null:0,'total_cents'=>$delivery?null:$subtotal-$discount,'estimated_total_cents'=>$subtotal-$discount,'restaurant_open'=>$this->open($rules),'delivery_status'=>$delivery?'manual_review_required':'not_applicable','checkout_allowed'=>$demo&&!$delivery&&$this->open($rules),'demo'=>$demo,'notes'=>array_values(array_filter([$delivery?'Liefergebiet und Lieferkosten müssen bestätigt werden.':null,$discount?'Abholrabatt: Pfandbehandlung noch zu bestätigen.':null,'Lokale Testbestellung; keine Übermittlung an das Restaurant.']))];
 }
 private function invalid(int $i,string $message): never {throw ValidationException::withMessages(["items.$i"=>$message]);}
}
