<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function quoteResponse(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    quoteResponse(405, ['success' => false, 'error' => 'invalid_request']);
}

require __DIR__ . '/includes/app_config.php';
require __DIR__ . '/includes/database.php';
require __DIR__ . '/includes/i18n.php';

try {
    loadAppEnvironment(__DIR__ . '/.env');
    setAppTimezone();
    startAppSession();
} catch (Throwable $exception) {
    error_log('Quote endpoint configuration failed: ' . get_class($exception));
    quoteResponse(503, ['success' => false, 'error' => 'unavailable']);
}

$locale = $_POST['locale'] ?? null;
if (!is_string($locale) || !in_array($locale, SUPPORTED_LOCALES, true)) {
    quoteResponse(400, ['success' => false, 'error' => 'invalid_request']);
}
$translations = loadTranslations($locale);

$submittedToken = $_POST['csrf_token'] ?? null;
$sessionToken = $_SESSION['quote_csrf_token'] ?? null;
if (
    !is_string($submittedToken)
    || !is_string($sessionToken)
    || !hash_equals($sessionToken, $submittedToken)
) {
    quoteResponse(403, ['success' => false, 'error' => 'invalid_request']);
}

$website = $_POST['website'] ?? '';
if (!is_string($website) || trim($website) !== '') {
    quoteResponse(422, ['success' => false, 'error' => 'invalid_request']);
}

$name = $_POST['name'] ?? null;
$company = $_POST['company'] ?? '';
$email = $_POST['email'] ?? null;
$phone = $_POST['phone'] ?? null;
$message = $_POST['message'] ?? null;
$services = $_POST['services'] ?? null;

if (
    !is_string($name)
    || !is_string($company)
    || !is_string($email)
    || !is_string($phone)
    || !is_string($message)
    || !is_array($services)
) {
    quoteResponse(422, ['success' => false, 'error' => 'invalid_request']);
}

$quote = [
    'name' => trim($name),
    'company' => trim($company),
    'email' => trim($email),
    'phone' => trim($phone),
    'message' => trim($message),
];

if (
    strlen($quote['name']) < 2
    || strlen($quote['name']) > 160
    || strlen($quote['company']) > 200
    || strlen($quote['email']) > 254
    || !filter_var($quote['email'], FILTER_VALIDATE_EMAIL)
    || !preg_match('/^[0-9+().\/\s-]{5,30}$/', $quote['phone'])
    || strlen($quote['message']) < 10
    || strlen($quote['message']) > 20000
    || count($services) < 1
    || count($services) > 4
) {
    quoteResponse(422, ['success' => false, 'error' => 'invalid_request']);
}

$serviceNames = [
    'drywall' => 's1_t',
    'painting' => 's2_t',
    'electrical' => 's3_t',
    'cleaning' => 's4_t',
];
$serviceLabels = [];
foreach ($services as $service) {
    if (!is_string($service) || !array_key_exists($service, $serviceNames)) {
        quoteResponse(422, ['success' => false, 'error' => 'invalid_request']);
    }
    $serviceLabels[] = $translations[$serviceNames[$service]];
}
$serviceLabels = array_values(array_unique($serviceLabels));

$lastSubmission = $_SESSION['quote_last_submission'] ?? 0;
$minimumInterval = appEnvInt('QUOTE_MIN_INTERVAL_SECONDS', 30, 0, 86400);
if (is_int($lastSubmission) && $minimumInterval > 0 && time() - $lastSubmission < $minimumInterval) {
    quoteResponse(429, ['success' => false, 'error' => 'rate_limited']);
}
$_SESSION['quote_last_submission'] = time();

$database = null;
try {
    $database = databaseConnection();
    $database->beginTransaction();
    $statement = $database->prepare(
        'INSERT INTO quotes (name, company, email, phone, services, message)
         VALUES (:name, :company, :email, :phone, :services, :message)'
    );
    $statement->execute([
        'name' => $quote['name'],
        'company' => $quote['company'],
        'email' => $quote['email'],
        'phone' => $quote['phone'],
        'services' => json_encode($serviceLabels, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'message' => $quote['message'],
    ]);
    $quoteId = (int) $database->lastInsertId();
    $reference = 'QT-' . date('Y') . '-' . str_pad((string) $quoteId, 6, '0', STR_PAD_LEFT);
    $update = $database->prepare('UPDATE quotes SET reference = :reference WHERE id = :id');
    $update->execute(['reference' => $reference, 'id' => $quoteId]);
    addAuditEntry($database, 'quote', $quoteId, 'created', 'website');
    $database->commit();
} catch (Throwable $exception) {
    if ($database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('Quote database operation failed: ' . get_class($exception));
    quoteResponse(503, ['success' => false, 'error' => 'unavailable']);
}

require __DIR__ . '/includes/quote_mailer.php';
$notificationSent = false;
try {
    sendQuoteNotification($quote, $serviceLabels);
    $notificationSent = true;
} catch (Throwable $exception) {
    error_log('Quote notification email failed: ' . get_class($exception) . ': ' . $exception->getMessage());
}

$notificationStatus = $notificationSent ? 'sent' : 'failed';
try {
    $update = $database->prepare('UPDATE quotes SET notification_status = :status WHERE id = :id');
    $update->execute(['status' => $notificationStatus, 'id' => $quoteId]);
    addAuditEntry(
        $database,
        'quote',
        $quoteId,
        $notificationSent ? 'notification_sent' : 'notification_failed',
        'system'
    );
} catch (Throwable $exception) {
    error_log('Quote notification status update failed: ' . get_class($exception));
}

quoteResponse(200, [
    'success' => true,
    'reference' => $reference,
    'notification_sent' => $notificationSent,
]);
