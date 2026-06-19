<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @package  Laravel
 * @author   Taylor Otwell <taylor@laravel.com>
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

// This file allows us to emulate Apache's "mod_rewrite" functionality from the
// built-in PHP web server. This provides a convenient way to test a Laravel
// application without having installed a "real" web server software here.
if ($uri !== '/') {
    // FIX: Servir manualmente los archivos si la ruta empieza con /public/
    if (strpos($uri, '/public/') === 0) {
        $file = __DIR__ . $uri;
        if (file_exists($file)) {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $mimeTypes = [
                'css' => 'text/css',
                'js'  => 'application/javascript',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg'=> 'image/jpeg',
                'svg' => 'image/svg+xml',
                'woff' => 'font/woff',
                'woff2' => 'font/woff2',
                'ttf' => 'font/ttf',
                'ico' => 'image/x-icon'
            ];
            if (isset($mimeTypes[$ext])) {
                header("Content-Type: " . $mimeTypes[$ext]);
            }
            readfile($file);
            exit;
        }
    }

    if (file_exists(__DIR__.'/public'.$uri)) {
        return false;
    }
}

require_once __DIR__.'/public/index.php';
