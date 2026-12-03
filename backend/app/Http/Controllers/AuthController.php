<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Mail};
use Illuminate\Validation\ValidationException;
class AuthController {
 private function email(Request $r): string {return strtolower(trim($r->validate(['email'=>'required|email:rfc|max:255'])['email']));}
 private function issue(User $user,string $purpose): void {
  $code=(string)random_int(100000,999999);
  DB::table('verification_codes')->updateOrInsert(['user_id'=>$user->id,'purpose'=>$purpose],['hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(10),'attempts'=>0,'created_at'=>now(),'updated_at'=>now()]);
  Mail::send('emails.code',['code'=>$code,'purpose'=>$purpose],fn($m)=>$m->to($user->email)->subject($purpose==='reset'?'Pizza Meile – Passwort zurücksetzen':'Pizza Meile – Bestätigungscode'));
 }
 private function consume(User $user,string $purpose,string $code,callable $success): void {
  $ok=DB::transaction(function()use($user,$purpose,$code,$success){$row=DB::table('verification_codes')->where('user_id',$user->id)->where('purpose',$purpose)->lockForUpdate()->first();if(!$row || $row->attempts>=5 || now()->gte($row->expires_at))return false;
   if(!Hash::check($code,$row->hash)){DB::table('verification_codes')->where('id',$row->id)->increment('attempts');return false;}
   DB::table('verification_codes')->where('id',$row->id)->delete();$success();return true;});
  if(!$ok)throw ValidationException::withMessages(['code'=>'Code ungültig oder abgelaufen.']);
 }
 public function register(Request $r){$email=$this->email($r);$v=$r->validate(['name'=>'required|string|max:100','password'=>'required|string|min:8|max:72|confirmed','phone'=>'nullable|string|max:40']);if(User::where('email',$email)->exists())throw ValidationException::withMessages(['email'=>'E-Mail bereits registriert.']);$user=User::create(['name'=>$v['name'],'email'=>$email,'password'=>$v['password'],'phone'=>$v['phone']??null]);$this->issue($user,'verify');return response()->json(['message'=>'Bestätigungscode gesendet.'],201);}
 public function login(Request $r){$email=$this->email($r);$v=$r->validate(['password'=>'required|string|max:72']);$u=User::where('email',$email)->first();if(!$u || !Hash::check($v['password'],$u->password))throw ValidationException::withMessages(['email'=>'E-Mail oder Passwort falsch.']);if(!$u->email_verified_at)return response()->json(['message'=>'E-Mail bestätigen.','code'=>'EMAIL_NOT_VERIFIED'],403);return $this->token($u);}
 private function token(User $u){return response()->json(['token'=>$u->createToken('mobile',['customer'],now()->addDays(30))->plainTextToken,'token_type'=>'Bearer','user'=>$u]);}
 public function verify(Request $r){$email=$this->email($r);$code=$r->validate(['code'=>'required|digits:6'])['code'];$u=User::where('email',$email)->first();if(!$u||$u->email_verified_at)throw ValidationException::withMessages(['code'=>'Code ungültig oder abgelaufen.']);$this->consume($u,'verify',(string)$code,function()use($u){$u->forceFill(['email_verified_at'=>now()])->save();});return response()->json(['message'=>'E-Mail bestätigt. Bitte anmelden.']);}
 public function resend(Request $r){$u=User::where('email',$this->email($r))->first();if($u && !$u->email_verified_at)$this->issue($u,'verify');return response()->json(['message'=>'Wenn das Konto existiert, wurde ein Code gesendet.']);}
 public function forgot(Request $r){$u=User::where('email',$this->email($r))->first();if($u)$this->issue($u,'reset');return response()->json(['message'=>'Wenn das Konto existiert, wurde ein Code gesendet.']);}
 public function reset(Request $r){$email=$this->email($r);$v=$r->validate(['code'=>'required|digits:6','password'=>'required|string|min:8|max:72|confirmed']);$u=User::where('email',$email)->first();if(!$u)throw ValidationException::withMessages(['code'=>'Code ungültig oder abgelaufen.']);$this->consume($u,'reset',(string)$v['code'],function()use($u,$v){$u->forceFill(['password'=>$v['password']])->save();$u->tokens()->delete();});return response()->json(['message'=>'Passwort geändert.']);}
 public function logout(Request $r){$r->user()->currentAccessToken()->delete();return response()->noContent();}
}
