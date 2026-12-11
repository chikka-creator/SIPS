<?php

// Entry point Vercel (serverless): front controller Laravel yang mandiri.
//
// JANGAN require ../public/index.php di sini: folder public/ adalah
// outputDirectory Vercel, jadi index.php di dalamnya disajikan sebagai
// file statis pada "/" (source code terunduh) sebelum rewrite sempat
// meneruskan request ke fungsi ini. Karena itu public/index.php juga
// dikecualikan dari deploy lewat .vercelignore (file lokalnya tetap
// utuh untuk Laragon/artisan serve).
//
// Logika berikut sama dengan public/index.php — jaga tetap sinkron bila
// salah satu berubah. Path relatif sama karena api/ dan public/
// sama-sama satu level di bawah root proyek.

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
