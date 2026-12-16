<?php
declare(strict_types=1);

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$segments = explode('/', str_replace('\\', '/', $requestPath));
$blockedSegments = ['.git', 'vendor', 'includes', 'lang'];

foreach ($segments as $segment) {
    if (
        preg_match('/^\.env(?:\..*)?$/i', $segment)
        || in_array(strtolower($segment), $blockedSegments, true)
    ) {
        http_response_code(404);
        echo 'Not Found';
        return true;
    }
}

$documentRoot = realpath(__DIR__);
$requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($requestPath, '/')));
if (
    $documentRoot !== false
    && $requestedFile !== false
    && ($requestedFile === $documentRoot || strpos($requestedFile, $documentRoot . DIRECTORY_SEPARATOR) === 0)
    && is_file($requestedFile)
) {
    return false;
}

require __DIR__ . '/index.php';
