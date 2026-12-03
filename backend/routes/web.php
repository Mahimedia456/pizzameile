<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service'=>'Pizza Meile API','version'=>'v1']));

require __DIR__.'/admin.php';
