<?php
namespace App\Http\Middleware;
use Closure;
class NoStore {
    public function handle($request, Closure $next) {
        $response=$next($request);
        $response->headers->set('Cache-Control','no-store, private');
        return $response;
    }
}
