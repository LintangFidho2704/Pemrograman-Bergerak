<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class RoleMiddleware {
    public function handle(Request $request, Closure $next, ?string $role=null) {
        $user = $request->user();
        if (!$user || $user->status !== 'active') {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['login_id'=>'Akun tidak aktif. Hubungi admin.']);
        }
        abort_unless($role===null || $user->role === $role, 403);
        return $next($request);
    }
}
