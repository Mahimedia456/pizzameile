<?php
namespace App\Http\Controllers;

use App\Services\{MenuService,OrderCommunication};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\{Rule,ValidationException};

class AdminLiveController {
    private const KINDS=['plain','pizza','pasta','side','salad'];
    private const FINAL=['completed','cancelled','rejected'];
    private function audit(Request $r,string $action,string $entity,string $id): void {
        DB::table('admin_activity')->insert(['user_id'=>$r->user('web')->id,'action'=>$action,'entity'=>$entity,'entity_id'=>$id,'created_at'=>now()]);
    }
    private function rules(): array {return app(MenuService::class)->setting('rules');}
    private function orderQuery(){return DB::table('orders');}
    public function show(Request $r,string $section='dashboard') {
        $data=['section'=>$section,'rules'=>$this->rules()];
        $r->validate(['q'=>'nullable|string|max:100','category'=>'nullable|string|max:20']);
        $q=trim((string)$r->query('q',''));
        if(in_array($section,['dashboard','reports'])){
            $day=now('Europe/Berlin')->startOfDay(); $start=$day->copy()->utc(); $end=$day->copy()->addDay()->utc();
            // Order timestamps are stored in the application's UTC timezone.
            $today=$this->orderQuery()->where('created_at','>=',$start)->where('created_at','<',$end);
            $data['metrics']=['Bestellungen heute'=>(clone $today)->count(),'Offene Bestellungen'=>$this->orderQuery()->whereNotIn('status',self::FINAL)->count(),'Aktive Artikel'=>DB::table('products as p')->join('categories as c','p.category_id','=','c.id')->where('p.active',true)->where('c.active',true)->count(),'Bezahlter Umsatz heute (ohne Test)'=>((clone $today)->where('is_demo',false)->where('payment_status','paid')->whereNotIn('status',['cancelled','rejected'])->sum('total_cents'))/100];
            $data['recent']=$this->orderQuery()->orderByDesc('id')->limit(8)->get();
            $data['daily']=collect(range(6,0))->map(function($offset){$day=now('Europe/Berlin')->subDays($offset)->startOfDay();$from=$day->copy()->utc();$until=$day->copy()->addDay()->utc();$query=$this->orderQuery()->where('created_at','>=',$from)->where('created_at','<',$until);return ['day'=>$day->format('d.m.'),'orders'=>(clone $query)->count(),'paid_cents'=>(clone $query)->where('is_demo',false)->where('payment_status','paid')->whereNotIn('status',['cancelled','rejected'])->sum('total_cents')];});
        }
        if(in_array($section,['orders','history','kitchen'])){
            $orders=$this->orderQuery(); if($section==='history')$orders->whereIn('status',self::FINAL);else $orders->whereNotIn('status',self::FINAL);
            if($q!=='')$orders->where(fn($b)=>$b->where('public_id','like','%'.$q.'%')->orWhere('customer_snapshot','like','%'.$q.'%'));
            $data['orders']=$orders->orderByDesc('id')->paginate(24)->withQueryString();
            $data['items']=DB::table('order_items')->whereIn('order_id',$data['orders']->pluck('id'))->get()->groupBy('order_id');
        }
        if($section==='products'){
            $products=DB::table('products as p')->join('categories as c','p.category_id','=','c.id')->select('p.*','c.name as category');
            if($q!=='')$products->where(fn($b)=>$b->where('p.id',$q)->orWhere('p.name','like','%'.$q.'%')->orWhere('p.description','like','%'.$q.'%'));
            if($r->filled('category'))$products->where('p.category_id',(string)$r->query('category'));
            $data['products']=$products->orderBy('p.sort_order')->paginate(24)->withQueryString();
            $data['variants']=DB::table('product_variants')->whereIn('product_id',$data['products']->pluck('id'))->orderBy('position')->get()->groupBy('product_id');
            $data['categories']=DB::table('categories')->orderBy('sort_order')->get();
        }
        if($section==='categories')$data['categories']=DB::table('categories as c')->select('c.*')->selectSub(DB::table('products')->selectRaw('count(*)')->whereColumn('category_id','c.id'),'product_count')->orderBy('sort_order')->get();
        if($section==='customers'||$section==='staff'){
            $users=DB::table('users')->select('id','name','email','phone','email_verified_at','role','created_at')->where('role',$section==='customers'?'customer':'admin');
            if($q!=='')$users->where(fn($b)=>$b->where('name','like','%'.$q.'%')->orWhere('email','like','%'.$q.'%'));
            $data['users']=$users->orderByDesc('id')->paginate(24)->withQueryString();
            if($section==='staff')$data['activity']=DB::table('admin_activity as a')->join('users as u','a.user_id','=','u.id')->select('a.*','u.name')->orderByDesc('a.id')->limit(30)->get();
        }
        return view('admin.live',$data);
    }
    public function productForm(?string $id=null){
        $p=$id===null?null:DB::table('products')->where('id',$id)->first(); if($id!==null)abort_unless($p,404);
        return view('admin.live',['section'=>'product-form','product'=>$p,'categories'=>DB::table('categories')->orderBy('sort_order')->get(),'variants'=>$p?DB::table('product_variants')->where('product_id',$id)->orderBy('position')->get():collect(),'rules'=>$this->rules()]);
    }
    public function saveProduct(Request $r,?string $id=null){
        $existing=$id===null?null:DB::table('products')->where('id',$id)->first(); if($id!==null)abort_unless($existing,404);
        $v=$r->validate(['id'=>$existing?'nullable':'required|string|max:20|regex:/^[A-Za-z0-9_-]+$/|unique:products,id','name'=>'required|string|max:255','description'=>'nullable|string|max:4000','category_id'=>'required|exists:categories,id','active'=>'required|boolean','prices'=>'required|array|min:1|max:4','prices.*'=>'required|integer|min:1|max:1000000','extras'=>'required|array|min:1|max:4','extras.*'=>'required|integer|min:0|max:1000000','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=4096,max_height=4096']);
        $category=DB::table('categories')->where('id',$v['category_id'])->first(); $kind=$category->kind; $count=$kind==='pizza'?4:1;
        if($existing && $existing->kind!==$kind)throw ValidationException::withMessages(['category_id'=>'Artikeltyp kann nicht geändert werden. Bitte neuen Artikel anlegen.']);
        if(array_keys($v['prices'])!==range(0,$count-1)||array_keys($v['extras'])!==range(0,$count-1))throw ValidationException::withMessages(['prices'=>'Für diesen Artikeltyp sind '.$count.' Preisvarianten erforderlich.']);
        if($kind!=='pizza' && (int)$v['extras'][0]!==0)throw ValidationException::withMessages(['extras'=>'Nur Pizza erlaubt Zutatenaufschläge.']);
        $pid=$id??$v['id']; $rules=$this->rules();$path=null;
        if($r->hasFile('image')){$path=$r->file('image')->store('pm08-products','local');if(!$path)throw ValidationException::withMessages(['image'=>'Bild konnte nicht gespeichert werden.']);}
        try{DB::transaction(function()use($r,$existing,$v,$pid,$kind,$count,$rules,$path){
            $fields=['category_id'=>$v['category_id'],'name'=>$v['name'],'description'=>$v['description']??'','kind'=>$kind,'active'=>(bool)$v['active'],'updated_at'=>now()];
            if($path)$fields['image_url']='/api/v1/product-images/'.basename($path);
            if($existing)DB::table('products')->where('id',$pid)->update($fields);else DB::table('products')->insert($fields+['id'=>$pid,'source_page'=>0,'sort_order'=>((int)DB::table('products')->max('sort_order'))+1,'created_at'=>now()]);
            for($i=0;$i<$count;$i++){
                $key=['product_id'=>$pid,'position'=>$i];$values=['label'=>$kind==='pizza'?$rules['pizza_sizes'][$i]['label']:'Standard','price_cents'=>$v['prices'][$i],'extra_cents'=>$v['extras'][$i],'updated_at'=>now()];
                if(DB::table('product_variants')->where($key)->exists())DB::table('product_variants')->where($key)->update($values);else DB::table('product_variants')->insert($key+$values+['active'=>true,'created_at'=>now()]);
            }
            $this->audit($r,$existing?'update':'create','product',$pid);
        });}catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}
        // Keep old uploaded images: existing clients may still reference them.
        return redirect()->route('admin.show','products')->with('success','Artikel gespeichert.');
    }
    public function saveCategory(Request $r,?string $id=null){
        $existing=$id===null?null:DB::table('categories')->where('id',$id)->first();if($id!==null)abort_unless($existing,404);
        $v=$r->validate(['id'=>$existing?'nullable':'required|string|max:20|regex:/^[A-Za-z0-9_-]+$/|unique:categories,id','name'=>['required','string','max:255',Rule::unique('categories','name')->ignore($id,'id')],'kind'=>['required',Rule::in(self::KINDS)],'notes'=>'nullable|string|max:2000','active'=>'required|boolean']);
        if($existing && $existing->kind!==$v['kind'])throw ValidationException::withMessages(['kind'=>'Artikeltyp bleibt unverändert.']);
        $cid=$id??$v['id'];DB::transaction(function()use($r,$existing,$v,$cid){$fields=['name'=>$v['name'],'kind'=>$v['kind'],'notes'=>$v['notes']??'','active'=>(bool)$v['active'],'updated_at'=>now()];if($existing)DB::table('categories')->where('id',$cid)->update($fields);else DB::table('categories')->insert($fields+['id'=>$cid,'source_heading'=>$v['name'],'sort_order'=>((int)DB::table('categories')->max('sort_order'))+1,'created_at'=>now()]);$this->audit($r,$existing?'update':'create','category',$cid);});return back()->with('success','Kategorie gespeichert.');
    }
    public static function transitions(string $status,string $mode): array {return match($status){'received'=>['confirmed','rejected'],'confirmed'=>['preparing','cancelled'],'preparing'=>[$mode==='pickup'?'ready':'out_for_delivery','cancelled'],'ready','out_for_delivery'=>['completed'],default=>[]};}
    public function updateOrder(Request $r,string $id){
        $v=$r->validate(['status'=>'required|string|max:40']);$updated=DB::transaction(function()use($r,$v,$id){$o=DB::table('orders')->where('public_id',$id)->lockForUpdate()->first();abort_unless($o,404);abort_unless((bool)$o->is_demo,403,'Nur Testbestellungen sind freigegeben.');if(!in_array($v['status'],self::transitions($o->status,$o->mode),true))throw ValidationException::withMessages(['status'=>'Statuswechsel nicht zulässig.']);DB::table('orders')->where('id',$o->id)->update(['status'=>$v['status'],'updated_at'=>now()]);$this->audit($r,'status:'.$v['status'],'order',$id); $updated=DB::table('orders')->find($o->id);app(OrderCommunication::class)->record($updated);return $updated;});app(OrderCommunication::class)->email($updated);return back()->with('success','Bestellstatus gespeichert.');
    }
    public function saveSettings(Request $r){
        $v=$r->validate(['restaurant'=>'required|array:name,address,telephone,whatsapp','restaurant.name'=>'required|string|max:255','restaurant.address'=>'required|string|max:255','restaurant.telephone'=>'required|string|max:40','restaurant.whatsapp'=>'required|string|max:40','hours'=>'required|array|size:7','hours.*'=>'required|array:open,close','hours.*.open'=>'required|date_format:H:i','hours.*.close'=>'required|date_format:H:i','pickup_percent'=>'required|integer|min:0|max:100','pickup_min'=>'required|integer|min:0|max:1000000','pasta_xxl'=>'required|integer|min:0|max:1000000']);
        ksort($v['hours']); if(array_keys($v['hours'])!==range(0,6))throw ValidationException::withMessages(['hours'=>'Alle sieben Wochentage sind erforderlich.']);
        foreach($v['hours'] as $h)if($h['open'] >= $h['close'])throw ValidationException::withMessages(['hours'=>'Schließzeit muss nach Öffnungszeit liegen.']);
        DB::transaction(function()use($r,$v){$row=DB::table('restaurant_settings')->where('key','rules')->lockForUpdate()->first();$rules=json_decode($row->value,true,512,JSON_THROW_ON_ERROR);$rules['restaurant']=$v['restaurant'];$rules['weekly_hours']=array_map(fn($h)=>[$h['open'],$h['close']],$v['hours']);$rules['pickup']['percent']=(int)$v['pickup_percent'];$rules['pickup']['min_subtotal_cents']=(int)$v['pickup_min'];$rules['pasta_xxl_cents']=(int)$v['pasta_xxl'];DB::table('restaurant_settings')->where('key','rules')->update(['value'=>json_encode($rules,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'updated_at'=>now()]);$this->audit($r,'update','settings','rules');});return back()->with('success','Einstellungen gespeichert.');
    }
    public function image(string $file){abort_unless(preg_match('/^[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)$/D',$file),404);$disk=Storage::disk('local');$path='pm08-products/'.$file;abort_unless($disk->exists($path),404);return $disk->response($path,null,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=86400']);}
}
