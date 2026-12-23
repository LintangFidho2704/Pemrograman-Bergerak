<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['role' => App\Http\Middleware\RoleMiddleware::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        $middleware->web(append: [App\Http\Middleware\NoStore::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Jangan mengirim konfirmasi sukses jika transaksi database gagal.
        $exceptions->render(function (\Illuminate\Database\QueryException $e, \Illuminate\Http\Request $request) {
            if ($request->isMethod('post') && !$request->expectsJson()) {
                return back()->withErrors(['database'=>'Penyimpanan gagal. Muat ulang halaman dan periksa data sebelum mencoba kembali.']);
            }
            return null;
        });
    })->create();
