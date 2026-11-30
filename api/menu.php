<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/menu.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$hero = glob(APP_ROOT . '/assets/img/hero.{png,jpg,jpeg,webp,svg}', GLOB_BRACE);

echo json_encode([
    'menu'   => load_menu(),
    'addons' => load_addons(),
    'hero'   => $hero ? 'assets/img/' . basename($hero[0]) : null,
], JSON_UNESCAPED_UNICODE);
