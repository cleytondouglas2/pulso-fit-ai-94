<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    echo '{"error":"method_not_allowed"}';
    exit;
}
if (!in_array($path, ['/', '/healthz'], true)) {
    http_response_code(404);
    echo '{"error":"not_found"}';
    exit;
}
require_once '/opt/argus/WooviSandbox.php';
echo json_encode([
    'service' => 'ArgusPay Woovi sandbox',
    'status' => 'ok',
    'environment' => 'sandbox',
    'adapter_loaded' => class_exists(\ArgusPayments\WooviSandbox::class),
    'financial_operations_enabled' => false,
    'production_connected' => false,
    'provider_connectivity_verified' => false,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
