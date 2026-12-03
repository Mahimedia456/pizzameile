<?php
use App\Models\User;
use Illuminate\Support\Facades\{Artisan,DB,Validator};
Artisan::command('pm:admin-create {email}', function () {
    if (!app()->environment('local') || config('database.default')!=='mysql' || DB::connection()->getDatabaseName()!=='pizzameile_local' || config('database.connections.mysql.host')!=='127.0.0.1' || config('database.connections.mysql.username')!=='pizzameile_app' || !empty(config('database.connections.mysql.url')) || DB::selectOne('SELECT DATABASE() AS name')->name!=='pizzameile_local') { $this->error('Nur die lokale Pizza-Meile-Datenbank ist erlaubt.'); return 1; }
    $email=strtolower(trim($this->argument('email')));
    if (Validator::make(['email'=>$email],['email'=>'required|email|max:255'])->fails() || User::where('email',$email)->exists()) { $this->error('Ungültige oder bereits verwendete E-Mail-Adresse. Bestehende Konten bleiben unverändert.');return 1; }
    $password=$this->secret('Admin-Passwort (mindestens 12 Zeichen)');
    if (!is_string($password) || strlen($password)<12 || strlen($password)>72 || $password!==$this->secret('Passwort wiederholen')) { $this->error('Passwörter ungültig oder stimmen nicht überein.');return 1; }
    $user=new User(['name'=>'Pizza Meile Admin','email'=>$email,'password'=>$password]);
    $user->forceFill(['role'=>'admin','email_verified_at'=>now()])->save();
    $this->info('Lokales Administratorkonto erstellt.'); return 0;
})->purpose('Create a separate local preview administrator');

Artisan::command('pm:admin-migrate', function () {
    if (!app()->environment('local') || config('database.default')!=='mysql' || DB::connection()->getDatabaseName()!=='pizzameile_local' || config('database.connections.mysql.host')!=='127.0.0.1' || (int)config('database.connections.mysql.port')!==3306 || config('database.connections.mysql.username')!=='pizzameile_app' || !empty(config('database.connections.mysql.url')) || DB::selectOne('SELECT DATABASE() AS name')->name!=='pizzameile_local') { $this->error('Expected local Pizza Meile database. Refusing migration.');return 1; }
    return $this->call('migrate');
})->purpose('Apply additive local admin migrations without reseeding');
