<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function apiResponse(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function apiAuthorizationHeader(): string
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (is_string($authorization) && $authorization !== '') {
        return $authorization;
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strtolower((string) $name) === 'authorization' && is_string($value)) {
                    return $value;
                }
            }
        }
    }
    return '';
}

function apiReadJson(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (!is_string($contentType) || !preg_match('/^application\/json(?:\s*;|$)/i', $contentType)) {
        apiResponse(415, ['error' => 'content_type_must_be_json']);
    }

    $contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? 0, FILTER_VALIDATE_INT);
    if ($contentLength !== false && $contentLength > 65536) {
        apiResponse(413, ['error' => 'payload_too_large']);
    }

    $body = file_get_contents('php://input', false, null, 0, 65537);
    if ($body !== false && strlen($body) > 65536) {
        apiResponse(413, ['error' => 'payload_too_large']);
    }
    $data = json_decode($body === false ? '' : $body, true);
    if (!is_array($data)) {
        apiResponse(400, ['error' => 'invalid_json']);
    }
    return $data;
}

function apiRequireToken(): void
{
    $expected = appEnv('API_TOKEN');
    $provided = apiAuthorizationHeader();
    if (!is_string($provided) || !preg_match('/^Bearer\s+(.+)$/i', $provided, $matches)) {
        apiResponse(401, ['error' => 'unauthorized']);
    }
    if (strlen($expected) < 32 || !hash_equals($expected, trim($matches[1]))) {
        apiResponse(401, ['error' => 'unauthorized']);
    }
}

function apiPageParameters(): array
{
    $limit = filter_var($_GET['limit'] ?? 50, FILTER_VALIDATE_INT);
    $offset = filter_var($_GET['offset'] ?? 0, FILTER_VALIDATE_INT);
    if ($limit === false || $limit < 1 || $limit > 100 || $offset === false || $offset < 0) {
        apiResponse(400, ['error' => 'invalid_pagination']);
    }
    return [$limit, $offset];
}

function apiLocalizedField($value, string $name, int $maximumLength = 2000): string
{
    if (!is_array($value)) {
        apiResponse(422, ['error' => 'invalid_' . $name]);
    }
    foreach (['es', 'en', 'pt', 'fr'] as $locale) {
        if (!isset($value[$locale]) || !is_string($value[$locale]) || trim($value[$locale]) === '' || strlen($value[$locale]) > $maximumLength) {
            apiResponse(422, ['error' => 'invalid_' . $name]);
        }
        $value[$locale] = trim($value[$locale]);
    }
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function apiProjectInput(array $payload, ?array $existing = null): array
{
    $allowedFields = [
        'category', 'status', 'location', 'area', 'norm', 'year',
        'title', 'short', 'scope', 'visibility',
    ];
    foreach ($payload as $key => $value) {
        if (!in_array($key, $allowedFields, true)) {
            apiResponse(422, ['error' => 'unknown_field', 'field' => $key]);
        }
    }

    $project = $existing ?? [];
    foreach ($allowedFields as $field) {
        if (!array_key_exists($field, $payload)) {
            continue;
        }
        $project[$field] = $payload[$field];
    }

    foreach (['category' => ['Drywall', 'Pintura', 'Eléctricas', 'Limpieza'], 'status' => ['En ejecución', 'Finalizada']] as $field => $values) {
        if (!isset($project[$field]) || !is_string($project[$field]) || !in_array($project[$field], $values, true)) {
            apiResponse(422, ['error' => 'invalid_' . $field]);
        }
    }
    if (!isset($project['location']) || !is_string($project['location']) || trim($project['location']) === '' || strlen($project['location']) > 180) {
        apiResponse(422, ['error' => 'invalid_location']);
    }

    $year = filter_var($project['year'] ?? null, FILTER_VALIDATE_INT);
    if ($year === false || $year < 1900 || $year > 2100) {
        apiResponse(422, ['error' => 'invalid_year']);
    }

    $localizedLimits = [
        'area' => 160,
        'norm' => 160,
        'title' => 240,
        'short' => 1200,
        'scope' => 4000,
    ];
    $encoded = [];
    foreach ($localizedLimits as $field => $maximumLength) {
        if (!isset($project[$field]) || !is_array($project[$field])) {
            apiResponse(422, ['error' => 'invalid_' . $field]);
        }
        $encoded[$field] = apiLocalizedField($project[$field], $field, $maximumLength);
    }

    $visibility = $project['visibility'] ?? 'published';
    if (!is_string($visibility) || !in_array($visibility, ['published', 'archived'], true)) {
        apiResponse(422, ['error' => 'invalid_visibility']);
    }

    return [
        'category' => $project['category'],
        'status' => $project['status'],
        'location' => trim($project['location']),
        'area' => $encoded['area'],
        'norm' => $encoded['norm'],
        'year' => $year,
        'title' => $encoded['title'],
        'short_description' => $encoded['short'],
        'scope' => $encoded['scope'],
        'visibility' => $visibility,
    ];
}

function apiProjectFromRow(array $row): array
{
    foreach (['area', 'norm', 'title', 'short_description', 'scope'] as $field) {
        $row[$field === 'short_description' ? 'short' : $field] = json_decode($row[$field], true, 512, JSON_THROW_ON_ERROR);
        if ($field === 'short_description') {
            unset($row['short_description']);
        }
    }
    $row['id'] = (int) $row['id'];
    $row['year'] = (int) $row['year'];
    return $row;
}

function apiProjectValues(array $project): array
{
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
    return [
        'category' => $project['category'],
        'status' => $project['status'],
        'location' => $project['location'],
        'area' => json_encode($project['area'], $jsonFlags),
        'norm' => json_encode($project['norm'], $jsonFlags),
        'year' => $project['year'],
        'title' => json_encode($project['title'], $jsonFlags),
        'short_description' => json_encode($project['short'] ?? $project['short_description'], $jsonFlags),
        'scope' => json_encode($project['scope'], $jsonFlags),
        'visibility' => $project['visibility'],
    ];
}

function apiJobInput(array $payload, array $existing): array
{
    $allowedFields = ['area', 'title', 'requirements', 'contract_type', 'location', 'status'];
    foreach ($payload as $key => $value) {
        if (!in_array($key, $allowedFields, true)) {
            apiResponse(422, ['error' => 'unknown_field', 'field' => $key]);
        }
    }

    $job = array_merge($existing, $payload);
    if (!isset($job['area']) || !is_string($job['area']) || !in_array($job['area'], ['Acabados', 'Eléctricas', 'Limpieza'], true)) {
        apiResponse(422, ['error' => 'invalid_area']);
    }
    if (!isset($job['status']) || !is_string($job['status']) || !in_array($job['status'], ['open', 'closed'], true)) {
        apiResponse(422, ['error' => 'invalid_status']);
    }
    if (!isset($job['location']) || !is_string($job['location']) || trim($job['location']) === '' || strlen($job['location']) > 180) {
        apiResponse(422, ['error' => 'invalid_location']);
    }

    $limits = ['title' => 200, 'requirements' => 2000, 'contract_type' => 120];
    foreach ($limits as $field => $maximumLength) {
        if (!isset($job[$field]) || !is_array($job[$field])) {
            apiResponse(422, ['error' => 'invalid_' . $field]);
        }
        $job[$field] = apiLocalizedField($job[$field], $field, $maximumLength);
    }

    return [
        'area' => $job['area'],
        'title' => $job['title'],
        'requirements' => $job['requirements'],
        'contract_type' => $job['contract_type'],
        'location' => trim($job['location']),
        'status' => $job['status'],
    ];
}

function apiUpdateStatus(PDO $database, string $resource, int $id, string $status): void
{
    $statuses = [
        'quotes' => ['new', 'in_progress', 'contacted', 'won', 'lost'],
        'applications' => ['new', 'reviewing', 'interview', 'selected', 'rejected'],
        'jobs' => ['open', 'closed'],
    ];
    if (!isset($statuses[$resource]) || !in_array($status, $statuses[$resource], true)) {
        apiResponse(422, ['error' => 'invalid_status']);
    }

    $table = $resource;
    $database->beginTransaction();
    $select = $database->prepare('SELECT status FROM ' . $table . ' WHERE id = :id FOR UPDATE');
    $select->execute(['id' => $id]);
    $record = $select->fetch();
    if (!$record) {
        $database->rollBack();
        apiResponse(404, ['error' => 'not_found']);
    }

    $previous = $record['status'];
    if ($previous !== $status) {
        $update = $database->prepare('UPDATE ' . $table . ' SET status = :status WHERE id = :id');
        $update->execute(['status' => $status, 'id' => $id]);
        addAuditEntry($database, rtrim($resource, 's'), $id, 'status_changed', 'integration', [
            'from' => $previous,
            'to' => $status,
        ]);
    }
    $database->commit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Allow: GET, POST, PATCH, DELETE, OPTIONS');
    http_response_code(204);
    exit;
}

require __DIR__ . '/includes/app_config.php';
require __DIR__ . '/includes/database.php';
try {
    loadAppEnvironment(__DIR__ . '/.env');
} catch (Throwable $exception) {
    error_log('API configuration failed: ' . get_class($exception));
    apiResponse(503, ['error' => 'unavailable']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
$resource = $_GET['resource'] ?? '';
$authorized = false;
$authorization = apiAuthorizationHeader();
if (is_string($authorization) && preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
    $expectedToken = appEnv('API_TOKEN');
    $authorized = strlen($expectedToken) >= 32 && hash_equals($expectedToken, trim($matches[1]));
}
if (!in_array($resource, ['jobs', 'projects'], true) || $method !== 'GET' || isset($_GET['id']) || isset($_GET['attachment'])) {
    apiRequireToken();
    $authorized = true;
}

try {
    $database = databaseConnection();
    if ($method === 'GET') {
        list($limit, $offset) = apiPageParameters();
        $requestedId = null;
        if (isset($_GET['id'])) {
            $requestedId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
            if ($requestedId === false || $requestedId < 1) {
                apiResponse(400, ['error' => 'invalid_id']);
            }
        }

        if ($resource === 'jobs') {
            $conditions = [];
            $parameters = [];
            if (!$authorized) {
                $conditions[] = "status = 'open'";
            }
            if (isset($_GET['area'])) {
                if (!is_string($_GET['area']) || !in_array($_GET['area'], ['Acabados', 'Eléctricas', 'Limpieza'], true)) {
                    apiResponse(400, ['error' => 'invalid_area']);
                }
                $conditions[] = 'area = :area';
                $parameters['area'] = $_GET['area'];
            }
            if ($requestedId !== null) {
                $conditions[] = 'id = :id';
                $parameters['id'] = $requestedId;
            }
            $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
            $countStatement = $database->prepare('SELECT COUNT(*) FROM jobs' . $where);
            foreach ($parameters as $key => $value) {
                $countStatement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $countStatement->execute();
            $total = (int) $countStatement->fetchColumn();
            $statement = $database->prepare('SELECT id, area, title, requirements, contract_type AS contract, location, status, created_at, updated_at FROM jobs' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
            foreach ($parameters as $key => $value) {
                $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $jobs = $statement->fetchAll();
            foreach ($jobs as &$job) {
                $job['id'] = (int) $job['id'];
                $job['title'] = json_decode($job['title'], true, 512, JSON_THROW_ON_ERROR);
                $job['reqs'] = json_decode($job['requirements'], true, 512, JSON_THROW_ON_ERROR);
                unset($job['requirements']);
                $job['contract'] = json_decode($job['contract'], true, 512, JSON_THROW_ON_ERROR);
            }
            unset($job);
            apiResponse(200, ['data' => $jobs, 'limit' => $limit, 'offset' => $offset, 'total' => $total]);
        }

        if ($resource === 'projects') {
            $conditions = [];
            $parameters = [];
            if (!$authorized) {
                $conditions[] = "visibility = 'published'";
            }
            foreach (['category' => ['Drywall', 'Pintura', 'Eléctricas', 'Limpieza'], 'status' => ['En ejecución', 'Finalizada']] as $filter => $allowedValues) {
                if (isset($_GET[$filter])) {
                    if (!is_string($_GET[$filter]) || !in_array($_GET[$filter], $allowedValues, true)) {
                        apiResponse(400, ['error' => 'invalid_' . $filter]);
                    }
                    $conditions[] = $filter . ' = :' . $filter;
                    $parameters[$filter] = $_GET[$filter];
                }
            }
            if ($requestedId !== null) {
                $conditions[] = 'id = :id';
                $parameters['id'] = $requestedId;
            }
            $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
            $countStatement = $database->prepare('SELECT COUNT(*) FROM portfolio_projects' . $where);
            foreach ($parameters as $key => $value) {
                $countStatement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $countStatement->execute();
            $total = (int) $countStatement->fetchColumn();
            $statement = $database->prepare(
                'SELECT id, category, status, location, area, norm, year, title,
                        short_description, scope, visibility, created_at, updated_at
                 FROM portfolio_projects' . $where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
            );
            foreach ($parameters as $key => $value) {
                $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $projects = array_map('apiProjectFromRow', $statement->fetchAll());
            apiResponse(200, ['data' => $projects, 'limit' => $limit, 'offset' => $offset, 'total' => $total]);
        }

        if ($resource === 'quotes') {
            $where = $requestedId === null ? '' : ' WHERE id = :id';
            $countStatement = $database->prepare('SELECT COUNT(*) FROM quotes' . $where);
            if ($requestedId !== null) {
                $countStatement->bindValue(':id', $requestedId, PDO::PARAM_INT);
            }
            $countStatement->execute();
            $total = (int) $countStatement->fetchColumn();
            $statement = $database->prepare('SELECT id, reference, name, company, email, phone, services, message, status, notification_status, created_at, updated_at FROM quotes' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
            if ($requestedId !== null) {
                $statement->bindValue(':id', $requestedId, PDO::PARAM_INT);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $rows = $statement->fetchAll();
            foreach ($rows as &$row) {
                $row['id'] = (int) $row['id'];
                $row['services'] = json_decode($row['services'], true, 512, JSON_THROW_ON_ERROR);
            }
            unset($row);
            apiResponse(200, ['data' => $rows, 'limit' => $limit, 'offset' => $offset, 'total' => $total]);
        }

        if ($resource === 'applications') {
            if (isset($_GET['attachment'])) {
                if ($_GET['attachment'] !== 'cv' || !isset($_GET['id'])) {
                    apiResponse(400, ['error' => 'invalid_attachment']);
                }
                $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    apiResponse(400, ['error' => 'invalid_id']);
                }
                $statement = $database->prepare('SELECT cv_filename, cv_data FROM applications WHERE id = :id');
                $statement->execute(['id' => $id]);
                $application = $statement->fetch();
                if (!$application) {
                    apiResponse(404, ['error' => 'not_found']);
                }
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="cv-' . (int) $id . '.pdf"');
                header('X-Content-Type-Options: nosniff');
                echo $application['cv_data'];
                exit;
            }
            $where = $requestedId === null ? '' : ' WHERE id = :id';
            $countStatement = $database->prepare('SELECT COUNT(*) FROM applications' . $where);
            if ($requestedId !== null) {
                $countStatement->bindValue(':id', $requestedId, PDO::PARAM_INT);
            }
            $countStatement->execute();
            $total = (int) $countStatement->fetchColumn();
            $statement = $database->prepare('SELECT id, application_number, job_id, role_title, name, identity_document, phone, city, experience_years, uniform_size, cv_filename, status, created_at, updated_at FROM applications' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
            if ($requestedId !== null) {
                $statement->bindValue(':id', $requestedId, PDO::PARAM_INT);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $applications = $statement->fetchAll();
            foreach ($applications as &$application) {
                $application['id'] = (int) $application['id'];
                $application['job_id'] = $application['job_id'] === null ? null : (int) $application['job_id'];
                $application['experience_years'] = (int) $application['experience_years'];
                $application['cv_url'] = 'api.php?resource=applications&id=' . (int) $application['id'] . '&attachment=cv';
            }
            unset($application);
            apiResponse(200, ['data' => $applications, 'limit' => $limit, 'offset' => $offset, 'total' => $total]);
        }

        if ($resource === 'audit') {
            $sql = 'SELECT id, entity_type, entity_id, action, actor, details, created_at FROM audit_logs';
            $filters = [];
            $parameters = [];
            if (isset($_GET['entity_type'], $_GET['entity_id'])) {
                if (!in_array($_GET['entity_type'], ['quote', 'application', 'job', 'project'], true)) {
                    apiResponse(400, ['error' => 'invalid_entity_type']);
                }
                $entityId = filter_var($_GET['entity_id'], FILTER_VALIDATE_INT);
                if ($entityId === false || $entityId < 1) {
                    apiResponse(400, ['error' => 'invalid_entity_id']);
                }
                $filters[] = 'entity_type = :entity_type AND entity_id = :entity_id';
                $parameters['entity_type'] = $_GET['entity_type'];
                $parameters['entity_id'] = $entityId;
            }
            $where = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);
            $countStatement = $database->prepare('SELECT COUNT(*) FROM audit_logs' . $where);
            foreach ($parameters as $key => $value) {
                $countStatement->bindValue(':' . $key, $value);
            }
            $countStatement->execute();
            $total = (int) $countStatement->fetchColumn();
            $sql .= $where;
            $sql .= ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
            $statement = $database->prepare($sql);
            foreach ($parameters as $key => $value) {
                $statement->bindValue(':' . $key, $value);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $entries = $statement->fetchAll();
            foreach ($entries as &$entry) {
                $entry['id'] = (int) $entry['id'];
                $entry['entity_id'] = (int) $entry['entity_id'];
                $entry['details'] = json_decode($entry['details'], true, 512, JSON_THROW_ON_ERROR);
            }
            unset($entry);
            apiResponse(200, ['data' => $entries, 'limit' => $limit, 'offset' => $offset, 'total' => $total]);
        }

        apiResponse(404, ['error' => 'unknown_resource']);
    }

    if ($method === 'POST' && $resource === 'jobs') {
        $payload = apiReadJson();
        $area = $payload['area'] ?? null;
        $location = $payload['location'] ?? null;
        if (!is_string($area) || !in_array($area, ['Acabados', 'Eléctricas', 'Limpieza'], true)) {
            apiResponse(422, ['error' => 'invalid_area']);
        }
        if (!is_string($location) || trim($location) === '' || strlen($location) > 180) {
            apiResponse(422, ['error' => 'invalid_location']);
        }
        $title = apiLocalizedField($payload['title'] ?? null, 'title', 200);
        $requirements = apiLocalizedField($payload['requirements'] ?? null, 'requirements');
        $contract = apiLocalizedField($payload['contract_type'] ?? null, 'contract_type', 120);
        $database->beginTransaction();
        $statement = $database->prepare(
            "INSERT INTO jobs (area, title, requirements, contract_type, location, status)
             VALUES (:area, :title, :requirements, :contract_type, :location, 'open')"
        );
        $statement->execute([
            'area' => $area,
            'title' => $title,
            'requirements' => $requirements,
            'contract_type' => $contract,
            'location' => trim($location),
        ]);
        $id = (int) $database->lastInsertId();
        addAuditEntry($database, 'job', $id, 'created', 'integration', ['status' => 'open']);
        $database->commit();
        apiResponse(201, ['id' => $id, 'status' => 'open']);
    }

    if ($method === 'POST' && $resource === 'projects') {
        $payload = apiReadJson();
        $project = apiProjectInput($payload);
        $database->beginTransaction();
        $statement = $database->prepare(
            'INSERT INTO portfolio_projects
             (category, status, location, area, norm, year, title, short_description, scope, visibility)
             VALUES
             (:category, :status, :location, :area, :norm, :year, :title, :short_description, :scope, :visibility)'
        );
        $statement->execute($project);
        $id = (int) $database->lastInsertId();
        addAuditEntry($database, 'project', $id, 'created', 'integration', [
            'visibility' => $project['visibility'],
        ]);
        $database->commit();
        apiResponse(201, ['id' => $id, 'visibility' => $project['visibility']]);
    }

    if ($method === 'PATCH' && $resource === 'projects' && isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            apiResponse(400, ['error' => 'invalid_id']);
        }
        $payload = apiReadJson();
        if ($payload === []) {
            apiResponse(400, ['error' => 'empty_patch']);
        }

        $database->beginTransaction();
        $select = $database->prepare(
            'SELECT id, category, status, location, area, norm, year, title,
                    short_description, scope, visibility, created_at, updated_at
             FROM portfolio_projects WHERE id = :id FOR UPDATE'
        );
        $select->execute(['id' => $id]);
        $row = $select->fetch();
        if (!$row) {
            $database->rollBack();
            apiResponse(404, ['error' => 'not_found']);
        }

        $current = apiProjectValues(apiProjectFromRow($row));
        $project = apiProjectInput($payload, apiProjectFromRow($row));
        $changed = [];
        foreach ($project as $field => $value) {
            if ($current[$field] !== $value) {
                $changed[$field] = ['from' => $current[$field], 'to' => $value];
            }
        }

        if ($changed !== []) {
            $update = $database->prepare(
                'UPDATE portfolio_projects
                 SET category = :category, status = :status, location = :location,
                     area = :area, norm = :norm, year = :year, title = :title,
                     short_description = :short_description, scope = :scope,
                     visibility = :visibility
                 WHERE id = :id'
            );
            $project['id'] = $id;
            $update->execute($project);
            $action = 'updated';
            if ($current['visibility'] === 'published' && $project['visibility'] === 'archived') {
                $action = 'archived';
            } elseif ($current['visibility'] === 'archived' && $project['visibility'] === 'published') {
                $action = 'restored';
            }
            addAuditEntry($database, 'project', $id, $action, 'integration', ['changes' => $changed]);
        }
        $database->commit();
        apiResponse(200, ['success' => true, 'id' => $id, 'visibility' => $project['visibility']]);
    }

    if ($method === 'PATCH' && $resource === 'jobs' && isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            apiResponse(400, ['error' => 'invalid_id']);
        }
        $payload = apiReadJson();
        if ($payload === []) {
            apiResponse(400, ['error' => 'empty_patch']);
        }

        $database->beginTransaction();
        $select = $database->prepare('SELECT id, area, title, requirements, contract_type, location, status FROM jobs WHERE id = :id FOR UPDATE');
        $select->execute(['id' => $id]);
        $row = $select->fetch();
        if (!$row) {
            $database->rollBack();
            apiResponse(404, ['error' => 'not_found']);
        }
        $existing = [
            'area' => $row['area'],
            'title' => json_decode($row['title'], true, 512, JSON_THROW_ON_ERROR),
            'requirements' => json_decode($row['requirements'], true, 512, JSON_THROW_ON_ERROR),
            'contract_type' => json_decode($row['contract_type'], true, 512, JSON_THROW_ON_ERROR),
            'location' => $row['location'],
            'status' => $row['status'],
        ];
        $job = apiJobInput($payload, $existing);
        $current = $existing;
        foreach (['title', 'requirements', 'contract_type'] as $field) {
            $current[$field] = json_encode($current[$field], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        $changed = [];
        foreach ($job as $field => $value) {
            if ($current[$field] !== $value) {
                $changed[$field] = ['from' => $current[$field], 'to' => $value];
            }
        }
        if ($changed !== []) {
            $job['id'] = $id;
            $update = $database->prepare(
                'UPDATE jobs
                 SET area = :area, title = :title, requirements = :requirements,
                     contract_type = :contract_type, location = :location, status = :status
                 WHERE id = :id'
            );
            $update->execute($job);
            $action = array_key_exists('status', $changed) ? 'status_changed' : 'updated';
            addAuditEntry($database, 'job', $id, $action, 'integration', ['changes' => $changed]);
        }
        $database->commit();
        apiResponse(200, ['success' => true, 'id' => $id, 'status' => $job['status']]);
    }

    if ($method === 'PATCH' && isset($_GET['id']) && in_array($resource, ['quotes', 'applications'], true)) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        $payload = apiReadJson();
        if ($id === false || $id < 1 || !isset($payload['status']) || !is_string($payload['status'])) {
            apiResponse(400, ['error' => 'invalid_request']);
        }
        apiUpdateStatus($database, $resource, $id, $payload['status']);
        apiResponse(200, ['success' => true, 'id' => $id, 'status' => $payload['status']]);
    }

    if ($method === 'DELETE' && isset($_GET['id']) && in_array($resource, ['jobs', 'projects'], true)) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            apiResponse(400, ['error' => 'invalid_id']);
        }

        if ($resource === 'jobs') {
            apiUpdateStatus($database, 'jobs', $id, 'closed');
            apiResponse(200, ['success' => true, 'id' => $id, 'status' => 'closed']);
        }

        $database->beginTransaction();
        $select = $database->prepare('SELECT visibility FROM portfolio_projects WHERE id = :id FOR UPDATE');
        $select->execute(['id' => $id]);
        $project = $select->fetch();
        if (!$project) {
            $database->rollBack();
            apiResponse(404, ['error' => 'not_found']);
        }
        if ($project['visibility'] !== 'archived') {
            $update = $database->prepare("UPDATE portfolio_projects SET visibility = 'archived' WHERE id = :id");
            $update->execute(['id' => $id]);
            addAuditEntry($database, 'project', $id, 'archived', 'integration', [
                'from' => $project['visibility'],
                'to' => 'archived',
            ]);
        }
        $database->commit();
        apiResponse(200, ['success' => true, 'id' => $id, 'visibility' => 'archived']);
    }

    header('Allow: GET, POST, PATCH, DELETE, OPTIONS');
    apiResponse(405, ['error' => 'method_not_allowed']);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('API database operation failed: ' . get_class($exception));
    apiResponse(503, ['error' => 'unavailable']);
}
