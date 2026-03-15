<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Regras da API
if (preg_match('/^\/api\/(.*)$/', $uri, $matches)) {
    $_GET['url'] = $matches[1];
    $_SERVER['REQUEST_URI'] = $uri; // Garante que o api.php veja a URI correta
    chdir(__DIR__ . '/api/v1');
    include 'api.php';
    exit;
}

if (preg_match('/^\/gold_api(.*)$/', $uri)) {
    include __DIR__ . '/callback/game_callback.php'; // Assumindo .php
    exit;
}

if (preg_match('/^\/infinitysoft_api(.*)$/', $uri)) {
    include __DIR__ . '/callback/game_callback.php';
    exit;
}

if (preg_match('/^\/igamewin(.*)$/', $uri)) {
    include __DIR__ . '/callback/igamewin.php';
    exit;
}

// Regras de Promoção
if (preg_match('/^\/api\/promo\/(.*)$/', $uri, $matches)) {
    $file = __DIR__ . '/promo/' . $matches[1];
    if (file_exists($file)) {
        header('Content-Type: application/json');
        readfile($file);
        exit;
    }
}

if (preg_match('/^\/promo\/(.*)$/', $uri, $matches)) {
    $file = __DIR__ . '/promo/' . $matches[1];
    if (file_exists($file)) {
        header('Content-Type: application/json');
        readfile($file);
        exit;
    }
}

// Se o arquivo ou diretório existir, serve ele
if (file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

// Caso contrário, manda para o index.php
include __DIR__ . '/index.php';
?>
