<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class LocalAdminPreview {
    public function handle(Request $request, Closure $next): Response {
        abort_unless(app()->environment(['local','testing']),404);
        if (!$request->routeIs('admin.login','admin.authenticate')) {
            $user=$request->user('web');
            if (!$user) return redirect()->route('admin.login');
            abort_unless($user->role==='admin',403);
        }
        return $next($request)->header('Cache-Control','no-store')->header('X-Content-Type-Options','nosniff');
    }
}
