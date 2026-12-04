<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class DemoAuth {
    public function handle(Request $request, Closure $next) {
        if (!$request->session()->get('passgo_admin')) return redirect()->route('login');
        return $next($request);
    }
}
