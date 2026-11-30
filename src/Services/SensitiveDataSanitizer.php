<?php

namespace Hewerthomn\ErrorTracker\Services;

use Throwable;

class SensitiveDataSanitizer
{
    public function sanitizeMessage(string $message): string
    {
        $message = $this->stripUrlQueries($message);
        $keys = array_merge(
            config('error-tracker.redaction.request_fields', []),
            config('error-tracker.redaction.headers', []),
        );

        if ($keys === []) {
            return $message;
        }

        $alternatives = implode('|', array_map(static fn (string $key): string => preg_quote($key, '~'), $keys));

        // Keep the key and separator and replace the entire quoted or unquoted value.
        $pattern = <<<'REGEX'
~(?<![\w.-]) (["']?(?:%s)["']?[ \t]*[:=][ \t]*)
    (?:(?:Bearer|Basic)[ \t]+)?
    (?:
        "(?:\\.|[^"\\\r\n])*+(?:"|\\?(?=\r?$))
        | '(?:\\.|[^'\\\r\n])*+(?:'|\\?(?=\r?$))
        | [^\s,;&<>()\[\]{}"']+
    )
~imx
REGEX;

        return preg_replace(sprintf($pattern, $alternatives), '$1[REDACTED]', $message) ?? '[REDACTED]';
    }

    public function withoutQueryString(string $url): string
    {
        return explode('?', $url, 2)[0];
    }

    public function sanitizeContext(array $context): array
    {
        return $this->sanitizeArray(
            $context,
            config('error-tracker.redaction.request_fields', [])
        );
    }

    public function sanitizeHeaders(array $headers): array
    {
        $sanitized = [];

        $redactedHeaders = array_map(
            static fn (string $header) => strtolower($header),
            config('error-tracker.redaction.headers', [])
        );

        foreach ($headers as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, $redactedHeaders, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = $this->sanitizeValue($value);
        }

        return $sanitized;
    }

    public function sanitizeArray(array $data, array $sensitiveKeys = []): array
    {
        $sanitized = [];
        $normalizedSensitiveKeys = array_map('strtolower', $sensitiveKeys);

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, $normalizedSensitiveKeys, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value, $sensitiveKeys);

                continue;
            }

            $sanitized[$key] = $this->sanitizeValue($value);
        }

        return $sanitized;
    }

    protected function sanitizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->sanitizeArray($value);
        }

        if (is_object($value)) {
            if (! $value instanceof Throwable && method_exists($value, '__toString')) {
                return $this->stripUrlQueries((string) $value);
            }

            return sprintf('[object:%s]', $value::class);
        }

        return is_string($value) ? $this->stripUrlQueries($value) : $value;
    }

    protected function stripUrlQueries(string $text): string
    {
        return preg_replace_callback(
            '~(?:[a-z][a-z0-9+.-]*://|(?<![\w/])/)[^\s<>"\x27\x60]*\?[^\s<>"\x27\x60]*~i',
            fn (array $matches): string => $this->withoutQueryString($matches[0]),
            $text,
        ) ?? '[REDACTED]';
    }
}
