<?php
declare(strict_types=1);

function loadAppEnvironment(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('Unable to read application environment file.');
    }

    foreach ($lines as $lineNumber => $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            throw new UnexpectedValueException('Invalid environment setting on line ' . ($lineNumber + 1) . '.');
        }

        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $name)) {
            throw new UnexpectedValueException('Invalid environment variable name on line ' . ($lineNumber + 1) . '.');
        }

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            if (strlen($value) < 2 || substr($value, -1) !== $quote) {
                throw new UnexpectedValueException('Unclosed environment value on line ' . ($lineNumber + 1) . '.');
            }
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

function appEnv(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function appEnvBool(string $name, bool $default = false): bool
{
    $value = strtolower(appEnv($name, $default ? 'true' : 'false'));
    if (in_array($value, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($value, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }

    throw new UnexpectedValueException('Invalid boolean environment value: ' . $name . '.');
}

function appEnvInt(string $name, int $default, int $minimum, int $maximum): int
{
    $value = filter_var(appEnv($name, (string) $default), FILTER_VALIDATE_INT);
    if ($value === false || $value < $minimum || $value > $maximum) {
        throw new UnexpectedValueException('Invalid integer environment value: ' . $name . '.');
    }

    return $value;
}

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionName = appEnv('SESSION_NAME', 'shalom_biladi_session');
    if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $sessionName)) {
        throw new UnexpectedValueException('Invalid session name configuration.');
    }

    $sameSite = appEnv('SESSION_SAME_SITE', 'Lax');
    if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
        throw new UnexpectedValueException('Invalid session SameSite configuration.');
    }

    $secure = appEnvBool('SESSION_SECURE_COOKIE', false)
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if ($sameSite === 'None' && !$secure) {
        throw new UnexpectedValueException('SameSite=None requires secure session cookies.');
    }

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => appEnvInt('SESSION_LIFETIME_SECONDS', 1800, 60, 86400),
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function setAppTimezone(): void
{
    $timezone = appEnv('APP_TIMEZONE', 'America/Bogota');
    if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
        throw new UnexpectedValueException('Invalid application timezone configuration.');
    }

    date_default_timezone_set($timezone);
}
