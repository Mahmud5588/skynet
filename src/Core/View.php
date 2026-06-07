<?php

declare(strict_types=1);

namespace SkyNet\Core;

/**
 * Lightweight template renderer. Views are plain PHP files in /views that are
 * rendered inside the shared layout. Output buffering captures the markup so
 * controllers can return a string rather than echoing directly.
 */
final class View
{
    private const VIEW_PATH = __DIR__ . '/../../views/';

    public function render(string $template, array $data = [], string $active = ''): string
    {
        $content = $this->capture($template, $data);

        // The "error" page and AJAX fragments render standalone (no chrome).
        if ($template === 'error' || ($data['_bare'] ?? false)) {
            return $content;
        }

        return $this->capture('layout', [
            'content' => $content,
            'active'  => $active,
            'title'   => $data['title'] ?? 'SkyNet',
        ]);
    }

    private function capture(string $template, array $data): string
    {
        $file = self::VIEW_PATH . $template . '.php';
        if (!is_file($file)) {
            return "View not found: {$template}";
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** Escapes a value for safe HTML output. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
