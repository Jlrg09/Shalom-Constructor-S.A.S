<?php
declare(strict_types=1);

function databaseConnection(): PDO
{
    $host = appEnv('DB_HOST');
    $name = appEnv('DB_NAME');
    $user = appEnv('DB_USER');
    $password = appEnv('DB_PASSWORD');

    if ($host === '' || $name === '' || $user === '') {
        throw new RuntimeException('MySQL database configuration is incomplete.');
    }

    $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';
    return new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function addAuditEntry(PDO $database, string $entityType, int $entityId, string $action, string $actor, array $details = []): void
{
    $statement = $database->prepare(
        'INSERT INTO audit_logs (entity_type, entity_id, action, actor, details)
         VALUES (:entity_type, :entity_id, :action, :actor, :details)'
    );
    $statement->execute([
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'action' => $action,
        'actor' => $actor,
        'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
}
