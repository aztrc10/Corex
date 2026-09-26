<?php

use Dedoc\Scramble\Generator;

function openApiJson(): string
{
    static $json = null;

    return $json ??= json_encode(app(Generator::class)());
}

/**
 * @return array<string, mixed>
 */
function openApi(): array
{
    return json_decode(openApiJson(), true);
}

dataset('recovery operations', [
    'verify email' => ['/auth/email/verify/{id}/{hash}', 'get', ['200', '403', '429'], true],
    'resend verification' => ['/auth/email/verification-notification', 'post', ['202', '422', '429', '503'], true],
    'forgot password' => ['/auth/forgot-password', 'post', ['200', '422', '429', '503'], true],
    'reset password' => ['/auth/reset-password', 'post', ['200', '422', '429', '503'], true],
    'change password' => ['/auth/password', 'put', ['200', '401', '403', '422', '429', '503'], false],
]);

it('documents exactly the agreed responses and the right security for each recovery operation', function (string $path, string $method, array $statuses, bool $isPublic): void {
    $operation = openApi()['paths'][$path][$method];

    expect(array_map('strval', array_keys($operation['responses'])))->toEqualCanonicalizing($statuses);

    if ($isPublic) {
        expect($operation['security'])->toBe([]);
    } else {
        expect($operation)->not->toHaveKey('security');
    }
})->with('recovery operations');

it('declares Sanctum bearer auth once for the whole document', function (): void {
    $document = openApi();

    expect($document['components']['securitySchemes'])->toBe(['http' => ['type' => 'http', 'scheme' => 'bearer']])
        ->and($document['security'])->toBe([['http' => []]])
        ->and($document['paths']['/auth/login']['post']['security'])->toBe([]);
});

it('types every error of a recovery operation as a problem detail picked by status', function (string $path, string $method): void {
    $document = openApi();
    $expected = ['422' => 'ValidationProblem', '429' => 'RateLimitProblem'];

    foreach (openApi()['paths'][$path][$method]['responses'] as $status => $response) {
        if ((int) $status < 400) {
            continue;
        }

        $response = isset($response['$ref'])
            ? $document['components']['responses'][basename($response['$ref'])]
            : $response;

        expect(array_keys($response['content']))->toBe(['application/problem+json'])
            ->and($response['content']['application/problem+json']['schema']['$ref'])
            ->toBe('#/components/schemas/'.($expected[$status] ?? 'Problem'));

        if ($status === 429) {
            expect($response['headers']['Retry-After'])->toMatchArray(['required' => true, 'schema' => ['type' => 'integer']]);
        }
    }
})->with('recovery operations');

it('defines the reusable RFC 9457 schemas', function (): void {
    $schemas = openApi()['components']['schemas'];

    expect($schemas['Problem']['required'])->toBe(['type', 'title', 'status', 'detail'])
        ->and($schemas['Problem']['properties']['type'])->toMatchArray(['type' => 'string', 'format' => 'uri'])
        ->and($schemas['Problem']['properties']['status']['type'])->toBe('integer')
        ->and($schemas['ValidationProblem']['allOf'][0]['$ref'])->toBe('#/components/schemas/Problem')
        ->and($schemas['ValidationProblem']['allOf'][1]['required'])->toBe(['errors'])
        ->and($schemas['RateLimitProblem']['allOf'][1]['properties']['retry_after']['type'])->toBe('integer');
});

it('types success envelopes with a null data and an empty meta object', function (string $path, string $method, array $statuses): void {
    $success = openApi()['paths'][$path][$method]['responses'][$statuses[0]]['content']['application/json']['schema'];

    expect($success['properties']['data']['type'])->toBe('null')
        ->and($success['properties']['meta']['type'])->toBe('object')
        ->and($success['required'])->toBe(['message', 'data', 'meta'])
        ->and(array_keys($success['examples'][0]))->toBe(['message', 'data', 'meta'])
        ->and($success['examples'][0]['message'])->toBeString()
        ->and($success['examples'][0]['data'])->toBeNull()
        ->and(json_decode(openApiJson())->paths->{$path}->{$method}->responses->{$statuses[0]}->content->{'application/json'}->schema->examples[0]->meta)
        ->toEqual(new stdClass);
})->with('recovery operations');

it('documents the signed link parameters of the verification endpoint', function (): void {
    $parameters = collect(openApi()['paths']['/auth/email/verify/{id}/{hash}']['get']['parameters'])->keyBy('name');

    expect($parameters->keys()->all())->toEqualCanonicalizing(['id', 'hash', 'expires', 'signature'])
        ->and($parameters->every(fn (array $parameter): bool => $parameter['required']))->toBeTrue()
        ->and($parameters['id']['in'])->toBe('path')
        ->and($parameters['id']['schema']['type'])->toBe('integer')
        ->and($parameters['expires']['in'])->toBe('query')
        ->and($parameters['signature']['schema']['type'])->toBe('string');
});

it('documents the reset body with a hex token and explicit confirmation', function (): void {
    $body = openApi()['paths']['/auth/reset-password']['post']['requestBody']['content']['application/json']['schema']['allOf'][1];

    expect($body['required'])->toEqualCanonicalizing(['token', 'email', 'password', 'password_confirmation'])
        ->and($body['properties']['token']['pattern'])->toBe('^[a-f0-9]{64}$');
});

it('keeps both 403 variants of the login instead of letting one overwrite the other', function (): void {
    $examples = openApi()['paths']['/auth/login']['post']['responses']['403']['content']['application/problem+json']['schema']['examples'];

    expect(array_column($examples, 'type'))->toBe([
        'https://corex.app/problems/account-inactive',
        'https://corex.app/problems/email-not-verified',
    ]);
});

it('documents error examples as actual problem bodies rather than example wrappers', function (string $path, string $method): void {
    $document = openApi();

    foreach ($document['paths'][$path][$method]['responses'] as $status => $response) {
        if ((int) $status < 400) {
            continue;
        }

        $response = isset($response['$ref'])
            ? $document['components']['responses'][basename($response['$ref'])]
            : $response;

        foreach ($response['content']['application/problem+json']['schema']['examples'] ?? [] as $example) {
            expect($example)->toHaveKeys(['type', 'title', 'status', 'detail'])
                ->not->toHaveKeys(['value', 'summary'])
                ->and($example['status'])->toBe((int) $status)
                ->and($example['type'])->toStartWith('https://corex.app/problems/')
                ->and($example['title'])->toBeString()
                ->and($example['detail'])->toBeString();

            if ((int) $status === 422) {
                expect($example['errors'])->toBeArray();
                foreach ($example['errors'] as $messages) {
                    expect($messages)->toBeArray()->each->toBeString();
                }
            }

            if ((int) $status === 429) {
                expect($example['retry_after'])->toBeInt()->toBeGreaterThanOrEqual(0);
            }
        }
    }
})->with('recovery operations');
