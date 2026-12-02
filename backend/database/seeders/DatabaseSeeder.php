<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  $data=json_decode(file_get_contents(database_path('data/catalog.v1.json')),true,512,JSON_THROW_ON_ERROR);
  if(count($data['products'])!==228 || count($data['categories'])!==17 || array_sum(array_map(fn($p)=>count($p['prices']),$data['products']))!==492) throw new \RuntimeException('Catalog integrity failed');
  DB::transaction(function() use ($data){
   $now=now(); $categories=[];
   foreach($data['categories'] as $i=>$c){$categories[$c['name']]=$c['id'];DB::table('categories')->insertOrIgnore(['id'=>$c['id'],'name'=>$c['name'],'source_heading'=>$c['source_heading'],'kind'=>$c['kind'],'notes'=>$c['notes'],'sort_order'=>$i,'created_at'=>$now,'updated_at'=>$now]);}
   foreach($data['products'] as $i=>$p){
    DB::table('products')->insertOrIgnore(['id'=>$p['id'],'category_id'=>$categories[$p['category']],'name'=>$p['name'],'description'=>$p['description'],'kind'=>$p['kind'],'source_page'=>$p['source_page'],'sort_order'=>$i,'created_at'=>$now,'updated_at'=>$now]);
    foreach($p['prices'] as $j=>$price){$size=$p['kind']==='pizza'?$data['rules']['pizza_sizes'][$j]:null;DB::table('product_variants')->insertOrIgnore(['product_id'=>$p['id'],'position'=>$j,'label'=>$size['label']??'Standard','price_cents'=>$price,'extra_cents'=>$size['extra_cents']??0,'created_at'=>$now,'updated_at'=>$now]);}
   }
   foreach(['rules'=>$data['rules'],'valid_from'=>$data['valid_from'],'source'=>$data['source']] as $key=>$value) DB::table('restaurant_settings')->insertOrIgnore(['key'=>$key,'value'=>json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'created_at'=>$now,'updated_at'=>$now]);
  });
 }
}
