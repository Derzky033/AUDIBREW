<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/landing.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['items' => landing_public()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);