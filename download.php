<?php
declare(strict_types=1);

require __DIR__ . '/includes/i18n.php';
require __DIR__ . '/includes/public_documents.php';

$locale = $_GET['lang'] ?? 'es';
if (!is_string($locale) || !in_array($locale, SUPPORTED_LOCALES, true)) {
    http_response_code(400);
    exit('Idioma no soportado.');
}

$translations = loadTranslations($locale);
$documentKey = $_GET['document'] ?? '';
$documents = publicDocumentCatalog();
if (!is_string($documentKey) || !array_key_exists($documentKey, $documents)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($translations['doc_not_found']);
}

$filename = $documents[$documentKey]['filename'];
$filePath = __DIR__ . DIRECTORY_SEPARATOR . 'documents' . DIRECTORY_SEPARATOR . $filename;
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($translations['doc_pdf_unavailable']);
}

$fileSize = filesize($filePath);
if ($fileSize === false) {
    error_log('Unable to determine size for public document: ' . $filename);
    http_response_code(500);
    exit('No se pudo preparar el archivo para descarga.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . $fileSize);
header('X-Content-Type-Options: nosniff');

if (readfile($filePath) === false) {
    error_log('Unable to stream public document: ' . $filename);
    http_response_code(500);
}
exit;
