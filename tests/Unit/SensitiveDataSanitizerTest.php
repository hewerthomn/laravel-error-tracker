<?php

use Hewerthomn\ErrorTracker\Services\SensitiveDataSanitizer;

it('redacts sensitive headers and context fields', function () {
    $sanitizer = app(SensitiveDataSanitizer::class);

    $headers = $sanitizer->sanitizeHeaders([
        'Authorization' => 'Bearer secret-token',
        'Cookie' => 'session=123',
        'Accept' => 'application/json',
    ]);

    $context = $sanitizer->sanitizeContext([
        'password' => 'secret-password',
        'token' => 'plain-token',
        'profile' => [
            'name' => 'Jane',
            'password_confirmation' => 'secret-password',
        ],
        'count' => 10,
    ]);

    expect($headers['Authorization'])->toBe('[REDACTED]')
        ->and($headers['Cookie'])->toBe('[REDACTED]')
        ->and($headers['Accept'])->toBe('application/json')
        ->and($context['password'])->toBe('[REDACTED]')
        ->and($context['token'])->toBe('[REDACTED]')
        ->and($context['profile']['password_confirmation'])->toBe('[REDACTED]')
        ->and($context['profile']['name'])->toBe('Jane')
        ->and($context['count'])->toBe(10);
});

it('sanitizes exception text while retaining diagnostic details', function (string $message, string $expected) {
    $sanitizer = app(SensitiveDataSanitizer::class);

    expect($sanitizer->sanitizeMessage($message))->toBe($expected)
        ->and($sanitizer->sanitizeMessage($expected))->toBe($expected);
})->with([
    'absolute URL' => [
        'Failed at "https://example.test/orders?view=fictional-view&token=fictional-token" with status 503',
        'Failed at "https://example.test/orders" with status 503',
    ],
    'relative URL' => [
        'Failed at /orders?filters[token]=fictional-token',
        'Failed at /orders',
    ],
    'plain values' => [
        'Rejected TOKEN=fictional-token, password: fictional-password',
        'Rejected TOKEN=[REDACTED], password: [REDACTED]',
    ],
    'quoted values' => [
        <<<'MESSAGE'
Rejected {"password": "fictional \"quoted\" password", "status": 503}, secret='fictional secret'
MESSAGE,
        'Rejected {"password": [REDACTED], "status": 503}, secret=[REDACTED]',
    ],
    'authorization header' => [
        'Authorization: Bearer fictional-bearer returned 401',
        'Authorization: [REDACTED] returned 401',
    ],
    'ordinary text' => [
        'User 12345 not found. Did the service return?',
        'User 12345 not found. Did the service return?',
    ],
]);

it('honors custom sensitive keys in exception messages', function () {
    config(['error-tracker.redaction.request_fields' => ['private.code']]);

    expect(app(SensitiveDataSanitizer::class)->sanitizeMessage('Rejected PRIVATE.CODE=fictional-code'))
        ->toBe('Rejected PRIVATE.CODE=[REDACTED]');
});
