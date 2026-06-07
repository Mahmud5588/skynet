<?php

declare(strict_types=1);

namespace SkyNet\Core;

/**
 * Thin wrapper over PHP sessions. The operational data structures (check-in
 * heap, boarding queue, cargo stack) are stateful across requests, so their
 * objects are serialized into the session between page loads.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!isset($_SESSION[$key])) {
            return $default;
        }
        $value = $_SESSION[$key];
        return is_string($value) && self::looksSerialized($value)
            ? unserialize($value, ['allowed_classes' => true])
            : $value;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = is_object($value) ? serialize($value) : $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** One-time flash message, consumed on read. */
    public static function flash(?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'] = $message;
            return null;
        }
        $value = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        return $value;
    }

    private static function looksSerialized(string $value): bool
    {
        return (bool) preg_match('/^(O:\d+:|a:\d+:|s:\d+:|i:\d+;|b:[01];|N;)/', $value);
    }
}
