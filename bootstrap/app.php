<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// Vercel (serverless): filesystem proyek read-only kecuali /tmp.
// Arahkan storage Laravel ke /tmp dan siapkan folder yang dibutuhkan
// (termasuk salinan placeholder kop/tanda tangan bila belum ada).
if (env('VERCEL')) {
    $storagePath = '/tmp/storage';
    $app->useStoragePath($storagePath);

    foreach ([
        '/framework/views',
        '/framework/cache/data',
        '/framework/sessions',
        '/app/public/settings',
        '/app/private',
        '/logs',
    ] as $directory) {
        if (! is_dir($storagePath.$directory)) {
            @mkdir($storagePath.$directory, 0777, true);
        }
    }

    foreach ([
        'kop-surat-placeholder.png',
        'tanda-tangan-placeholder.png',
    ] as $placeholder) {
        $target = $storagePath.'/app/public/settings/'.$placeholder;
        $source = dirname(__DIR__).'/resources/placeholders/'.$placeholder;

        if (! file_exists($target) && file_exists($source)) {
            @copy($source, $target);
        }
    }
}

return $app;
