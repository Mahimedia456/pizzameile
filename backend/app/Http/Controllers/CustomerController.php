<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CustomerController {
 public function me(Request $r){return $r->user();}
 public function update(Request $r){$r->user()->update($r->validate(['name'=>'sometimes|required|string|max:100','phone'=>'nullable|string|max:40']));return $r->user();}
 private function addressesQuery(Request $r){return DB::table('addresses')->where('user_id',$r->user()->id);}
 public function addresses(Request $r){return $this->addressesQuery($r)->orderBy('id')->get();}
 private function addressData(Request $r){return $r->validate(['street'=>'required|string|max:150','house_number'=>'required|string|max:20','postcode'=>'required|digits:5','city'=>'required|string|max:100','notes'=>'nullable|string|max:500']);}
 public function storeAddress(Request $r){$id=DB::table('addresses')->insertGetId($this->addressData($r)+['user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);return response()->json($this->addressesQuery($r)->where('id',$id)->first(),201);}
 public function updateAddress(Request $r,int $id){$q=$this->addressesQuery($r)->where('id',$id);abort_unless($q->exists(),404);$q->update($this->addressData($r)+['updated_at'=>now()]);return $q->first();}
 public function deleteAddress(Request $r,int $id){abort_unless($this->addressesQuery($r)->where('id',$id)->delete(),404);return response()->noContent();}
}
