<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
class AdminPreviewController {
    public function login(Request $request) {
        if ($request->user('web')?->role==='admin') return redirect()->route('admin.show');
        return view('admin.login');
    }
    public function authenticate(Request $request) {
        $input=$request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:255']);
        if (!Auth::guard('web')->attempt(['email'=>$input['email'],'password'=>$input['password'],'role'=>'admin'])) {
            return back()->withErrors(['email'=>'Anmeldung fehlgeschlagen.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->route('admin.show');
    }
    public function logout(Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
    public function show(Request $request, string $section='dashboard') {
        $catalog=json_decode(file_get_contents(database_path('data/catalog.v1.json')),true,512,JSON_THROW_ON_ERROR);
        return view('admin.workspace',['section'=>$section,'catalog'=>$catalog,'adminName'=>$request->user('web')->name]);
    }
}
