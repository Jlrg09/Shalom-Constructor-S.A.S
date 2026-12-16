<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function applicationResponse(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    applicationResponse(405, ['success' => false, 'error' => 'invalid_request']);
}

require __DIR__ . '/includes/app_config.php';
require __DIR__ . '/includes/database.php';

try {
    loadAppEnvironment(__DIR__ . '/.env');
    setAppTimezone();
    startAppSession();
} catch (Throwable $exception) {
    error_log('Application endpoint configuration failed: ' . get_class($exception));
    applicationResponse(503, ['success' => false, 'error' => 'unavailable']);
}

$submittedToken = $_POST['csrf_token'] ?? null;
$sessionToken = $_SESSION['application_csrf_token'] ?? null;
if (
    !is_string($submittedToken)
    || !is_string($sessionToken)
    || !hash_equals($sessionToken, $submittedToken)
) {
    applicationResponse(403, ['success' => false, 'error' => 'invalid_request']);
}

$website = $_POST['website'] ?? '';
if (!is_string($website) || trim($website) !== '') {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_request']);
}

$fields = [];
foreach (['locale', 'role', 'name', 'doc', 'phone', 'city', 'experience', 'uniform_size', 'job_id'] as $field) {
    $value = $_POST[$field] ?? null;
    if (!is_string($value)) {
        applicationResponse(422, ['success' => false, 'error' => 'invalid_request']);
    }
    $fields[$field] = trim($value);
}

$experience = filter_var($fields['experience'], FILTER_VALIDATE_INT);
$jobId = $fields['job_id'] === '' ? null : filter_var($fields['job_id'], FILTER_VALIDATE_INT);
if (
    !in_array($fields['locale'], ['es', 'en', 'pt', 'fr'], true)
    || strlen($fields['role']) < 2 || strlen($fields['role']) > 200
    || strlen($fields['name']) < 2 || strlen($fields['name']) > 160
    || strlen($fields['doc']) < 4 || strlen($fields['doc']) > 60
    || strlen($fields['phone']) < 5 || strlen($fields['phone']) > 30
    || !preg_match('/^[0-9+().\/\s-]+$/', $fields['phone'])
    || strlen($fields['city']) < 2 || strlen($fields['city']) > 120
    || $experience === false || $experience < 0 || $experience > 45
    || !in_array($fields['uniform_size'], ['S', 'M', 'L', 'XL'], true)
    || ($jobId !== null && ($jobId === false || $jobId < 1))
) {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_request']);
}

$upload = $_FILES['cv'] ?? null;
if (
    !is_array($upload)
    || !isset($upload['error'], $upload['tmp_name'], $upload['size'], $upload['name'])
    || !is_int($upload['error'])
    || !is_string($upload['tmp_name'])
    || !is_int($upload['size'])
    || !is_string($upload['name'])
) {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_cv']);
}
if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_cv']);
}
if ($upload['size'] < 1 || $upload['size'] > 5 * 1024 * 1024) {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_cv']);
}

if (!class_exists('finfo')) {
    error_log('The PHP fileinfo extension is required to validate application CVs.');
    applicationResponse(503, ['success' => false, 'error' => 'unavailable']);
}
$fileInfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $fileInfo->file($upload['tmp_name']);
$fileHandle = fopen($upload['tmp_name'], 'rb');
$fileSignature = $fileHandle === false ? false : fread($fileHandle, 5);
if ($fileHandle !== false) {
    fclose($fileHandle);
}
if ($mimeType !== 'application/pdf' || $fileSignature !== '%PDF-') {
    applicationResponse(422, ['success' => false, 'error' => 'invalid_cv']);
}

$lastSubmission = $_SESSION['application_last_submission'] ?? 0;
$minimumInterval = appEnvInt('APPLICATION_MIN_INTERVAL_SECONDS', 30, 0, 86400);
if (is_int($lastSubmission) && $minimumInterval > 0 && time() - $lastSubmission < $minimumInterval) {
    applicationResponse(429, ['success' => false, 'error' => 'rate_limited']);
}

$cvData = file_get_contents($upload['tmp_name']);
if ($cvData === false) {
    error_log('Application CV could not be read.');
    applicationResponse(503, ['success' => false, 'error' => 'unavailable']);
}

try {
    $database = databaseConnection();
    $database->beginTransaction();

    if ($jobId !== null) {
        $jobStatement = $database->prepare("SELECT title FROM jobs WHERE id = :id AND status = 'open' FOR UPDATE");
        $jobStatement->execute(['id' => $jobId]);
        $job = $jobStatement->fetch();
        if (!$job) {
            $database->rollBack();
            applicationResponse(422, ['success' => false, 'error' => 'job_unavailable']);
        }

        $titles = json_decode($job['title'], true, 512, JSON_THROW_ON_ERROR);
        $currentRole = $titles[$fields['locale']] ?? null;
        if (!is_string($currentRole) || $fields['role'] !== $currentRole) {
            $database->rollBack();
            applicationResponse(422, ['success' => false, 'error' => 'job_unavailable']);
        }
        $fields['role'] = $currentRole;
    }

    $statement = $database->prepare(
        'INSERT INTO applications
         (job_id, role_title, name, identity_document, phone, city, experience_years, uniform_size, cv_filename, cv_data)
         VALUES (:job_id, :role_title, :name, :identity_document, :phone, :city, :experience_years, :uniform_size, :cv_filename, :cv_data)'
    );
    $statement->bindValue(':job_id', $jobId, $jobId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $statement->bindValue(':role_title', $fields['role']);
    $statement->bindValue(':name', $fields['name']);
    $statement->bindValue(':identity_document', $fields['doc']);
    $statement->bindValue(':phone', $fields['phone']);
    $statement->bindValue(':city', $fields['city']);
    $statement->bindValue(':experience_years', $experience, PDO::PARAM_INT);
    $statement->bindValue(':uniform_size', $fields['uniform_size']);
    $statement->bindValue(':cv_filename', basename(str_replace('\\', '/', $upload['name'])));
    $statement->bindValue(':cv_data', $cvData, PDO::PARAM_LOB);
    $statement->execute();

    $applicationId = (int) $database->lastInsertId();
    $applicationNumber = 'HV-' . date('Y') . '-' . str_pad((string) $applicationId, 6, '0', STR_PAD_LEFT);
    $update = $database->prepare('UPDATE applications SET application_number = :number WHERE id = :id');
    $update->execute(['number' => $applicationNumber, 'id' => $applicationId]);
    addAuditEntry($database, 'application', $applicationId, 'created', 'website');
    $database->commit();
    $_SESSION['application_last_submission'] = time();
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('Application database operation failed: ' . get_class($exception));
    applicationResponse(503, ['success' => false, 'error' => 'unavailable']);
}

applicationResponse(200, [
    'success' => true,
    'application_number' => $applicationNumber,
]);
