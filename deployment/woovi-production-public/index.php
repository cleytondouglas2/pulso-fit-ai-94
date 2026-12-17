<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Cache-Control: no-store');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'],true)) { http_response_code(405); exit; }
if ($path !== '/healthz' && $path !== '/') { http_response_code(404); exit; }
echo '{"service":"argus-woovi-preflight","status":"ok","financial_operations_enabled":false}';
