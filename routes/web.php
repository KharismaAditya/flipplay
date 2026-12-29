<?php

use Illuminate\Support\Facades\Route;

$serveHtml = fn (string $file) => response()->file(public_path("src/{$file}"), [
    'Content-Type' => 'text/html; charset=UTF-8',
]);

// Descriptive public URLs
Route::get('/', fn () => $serveHtml('index.html'))->name('home');
Route::get('/catalog', fn () => $serveHtml('vibe-grid.html'))->name('catalog');
Route::redirect('/vibe-grid', '/catalog', 301);

Route::get('/login', fn () => $serveHtml('login.html'))->name('login');
Route::get('/register', fn () => $serveHtml('register.html'))->name('register');
Route::get('/dashboard', fn () => $serveHtml('dashboard.html'))->name('dashboard');
Route::get('/quiz', fn () => $serveHtml('quiz.html'))->name('quiz');
Route::get('/creator-studio', fn () => $serveHtml('creator-studio.html'))->name('creator-studio');

Route::get('/sitemap.xml', function () {
    $lastmod = now()->toDateString();
    $urls = [
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => url('/catalog'), 'priority' => '0.9', 'changefreq' => 'daily'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$u['loc']}</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
