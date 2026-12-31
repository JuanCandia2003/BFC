<?php

declare(strict_types=1);

namespace Src\Core;

class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, int $status = 302): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $url);
        }

        exit;
    }

    public static function error(int $code, string $message): never
    {
        if (!headers_sent()) {
            http_response_code($code);
        }

        $isAjax = (
            isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) || (
            isset($_SERVER['HTTP_ACCEPT']) &&
            str_contains((string) $_SERVER['HTTP_ACCEPT'], 'application/json')
        );

        if ($isAjax) {
            self::json(['error' => true, 'code' => $code, 'message' => $message], $code);
        }

        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        echo "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"UTF-8\"><title>Error {$code}</title></head>"
            . "<body style=\"font-family:system-ui,sans-serif;padding:2rem;text-align:center;\">"
            . "<h1>Error {$code}</h1><p>{$safeMessage}</p>"
            . "<p><a href=\"/\">Volver al inicio</a></p></body></html>";
        exit;
    }
}
