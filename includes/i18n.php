<?php
declare(strict_types=1);

const SUPPORTED_LOCALES = ['es', 'en', 'pt', 'fr'];

function loadTranslations(string $locale): array
{
    if (!in_array($locale, SUPPORTED_LOCALES, true)) {
        throw new InvalidArgumentException('Unsupported language: ' . $locale);
    }

    $catalog = require __DIR__ . '/../lang/' . $locale . '.php';

    if (!is_array($catalog)) {
        throw new RuntimeException('Language catalog must return an array: ' . $locale);
    }

    return $catalog;
}

function t(string $key): string
{
    global $translations;

    if (!isset($translations) || !array_key_exists($key, $translations) || !is_string($translations[$key])) {
        throw new OutOfBoundsException('Missing language key: ' . $key);
    }

    return htmlspecialchars($translations[$key], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
