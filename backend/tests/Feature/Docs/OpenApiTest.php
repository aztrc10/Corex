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
    static $document = null;

    return $document ??= json_decode(openApiJson(), true);
}

dataset('recovery operations', [
    'verify email' => ['/auth/email/verify/{id}/{hash}', 'get', ['200', '403', '429', '500'], true],
    'resend verification' => ['/auth/email/verification-notification', 'post', ['202', '422', '429', '500', '503'], true],
    'forgot password' => ['/auth/forgot-password', 'post', ['200', '422', '429', '500', '503'], true],
    'reset password' => ['/auth/reset-password', 'post', ['200', '422', '429', '500', '503'], true],
    'change password' => ['/auth/password', 'put', ['200', '401', '403', '422', '429', '500', '503'], false],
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

dataset('refactored user operations', [
    'overview' => ['/user/overview', 'get', '200', ['data', 'message']],
    'pattern catalog' => ['/user/patterns', 'get', '200', ['data', 'links', 'meta', 'message']],
    'pattern progress' => ['/user/patterns/{pattern}/progress', 'get', '200', ['data', 'message']],
    'roadmap' => ['/user/roadmap', 'get', '200', ['data', 'message']],
]);

it('keeps authenticated user operation envelopes and documented responses', function (string $path, string $method, string $success, array $fields): void {
    $document = openApi();
    $operation = $document['paths'][$path][$method];
    $schema = $operation['responses'][$success]['content']['application/json']['schema'];

    expect($document['security'])->toBe([['http' => []]])
        ->and($operation)->not->toHaveKey('security')
        ->and($schema['required'])->toEqualCanonicalizing($fields)
        ->and(array_keys($schema['properties']))->toEqualCanonicalizing($fields)
        ->and($schema['examples'][0])->toHaveKeys($fields)
        ->and($operation['responses'])->toHaveKey('401');
})->with('refactored user operations');

it('types the overview, progress, and roadmap projections instead of treating their arrays as strings', function (): void {
    $schemas = openApi()['components']['schemas'];
    $overview = $schemas['UserOverviewResource']['properties'];
    $progress = $schemas['PatternProgressResource']['properties'];
    $roadmap = $schemas['RoadmapResource']['properties'];

    expect($overview['reviews']['properties']['due_this_week']['type'])->toBe('integer')
        ->and($overview['review_queue']['items']['properties']['retention']['type'])->toBe(['number', 'null'])
        ->and($overview['last_practiced']['type'])->toContain('null')
        ->and($progress['curve']['type'])->toContain('object', 'null')
        ->and($progress['projection']['type'])->toContain('object', 'null')
        ->and($progress['attempts']['properties']['total']['type'])->toBe('integer')
        ->and($roadmap['nodes']['type'])->toBe('array')
        ->and($roadmap['nodes']['items']['properties']['state']['type'])->toContain('object', 'null')
        ->and($roadmap['nodes']['items']['properties']['state']['properties']['next_review_due']['format'])->toBe('date-time')
        ->and($roadmap['nodes']['items']['properties']['state']['properties']['is_overdue']['type'])->toBe('boolean')
        ->and($roadmap['edges']['items']['properties']['pattern_id']['type'])->toBe('integer');
});

it('keeps the loaded patterns relation and problem errors in administrative problem operations', function (string $method): void {
    $operation = openApi()['paths']['/admin/problems/{problem}'][$method];
    $schema = $operation['responses']['200']['content']['application/json']['schema'];

    expect($schema['properties']['data']['allOf'][0]['$ref'])->toBe('#/components/schemas/ProblemResource')
        ->and($schema['properties']['data']['allOf'][1]['required'])->toContain('patterns')
        ->and($operation['responses']['404']['content'])->toHaveKey('application/problem+json');
})->with(['get', 'patch']);

it('documents middleware errors for protected and throttled routes', function (): void {
    $document = openApi();

    foreach (['/user/overview' => 'get', '/user/reports' => 'post', '/admin/problems' => 'post'] as $path => $method) {
        $responses = $document['paths'][$path][$method]['responses'];

        expect($responses)->toHaveKeys(['401', '403', '429'])
            ->and($responses['403']['content']['application/problem+json']['schema']['$ref'])->toBe('#/components/schemas/Problem')
            ->and($responses['429']['content']['application/problem+json']['schema']['$ref'])->toBe('#/components/schemas/RateLimitProblem')
            ->and($responses['429']['headers']['Retry-After']['required'])->toBeTrue();
    }
});

it('documents the generic 500 problem on every operation', function (): void {
    $operations = collect(openApi()['paths'])->flatMap(fn (array $path): array => array_values($path));

    expect($operations)->not->toBeEmpty()->each(function ($operation): void {
        $operation->toHaveKey('responses.500')
            ->and($operation->value['responses']['500']['content']['application/problem+json']['schema']['$ref'])->toBe('#/components/schemas/Problem');
    });
});

it('documents the 409 conflicts on concurrent writes', function (string $path, string $method, string $type): void {
    $response = openApi()['paths'][$path][$method]['responses']['409']['content']['application/problem+json'];

    expect($response['schema']['$ref'])->toBe('#/components/schemas/Problem')
        ->and($response['schema']['examples'][0]['type'])->toBe("https://corex.app/problems/{$type}");
})->with([
    'report' => ['/user/reports', 'post', 'request-in-progress'],
    'create pattern' => ['/admin/patterns', 'post', 'conflict'],
    'update pattern' => ['/admin/patterns/{pattern}', 'patch', 'conflict'],
    'create problem' => ['/admin/problems', 'post', 'conflict'],
    'update problem' => ['/admin/problems/{problem}', 'patch', 'conflict'],
    'add prerequisite' => ['/admin/patterns/{pattern}/prerequisites', 'post', 'request-in-progress'],
    'repoint prerequisite' => ['/admin/patterns/{pattern}/prerequisites/{prerequisite}', 'patch', 'request-in-progress'],
    'delete reported pattern' => ['/admin/patterns/{pattern}', 'delete', 'resource-in-use'],
    'delete reported problem' => ['/admin/problems/{problem}', 'delete', 'resource-in-use'],
    'approve reviewed candidate' => ['/admin/problem-candidates/{candidate}/approve', 'post', 'candidate-already-reviewed'],
    'reject reviewed candidate' => ['/admin/problem-candidates/{candidate}/reject', 'post', 'candidate-already-reviewed'],
]);

it('documents catalog keys as strings, since they accept an id or a slug, and report and candidate ids as integers', function (): void {
    $types = collect(openApi()['paths'])
        ->flatMap(fn (array $operations): array => array_values($operations))
        ->flatMap(fn (array $operation): array => $operation['parameters'] ?? [])
        ->where('in', 'path')
        ->groupBy('name')
        ->map(fn ($parameters) => $parameters->pluck('schema.type')->unique()->values()->all());

    expect($types->only(['candidate', 'pattern', 'prerequisite', 'problem', 'report'])->sortKeys()->all())->toBe([
        'candidate' => ['integer'],
        'pattern' => ['string'],
        'prerequisite' => ['string'],
        'problem' => ['string'],
        'report' => ['integer'],
    ]);
});

it('keeps resource primitives and documented request values precise', function (): void {
    $document = openApi();
    $schemas = $document['components']['schemas'];
    $queue = $schemas['ReviewQueueItemResource']['properties'];
    $report = $schemas['ReportResource']['properties'];
    $login = $document['paths']['/auth/login']['post']['responses']['200']['content']['application/json']['schema'];
    $filters = collect($document['paths']['/user/reports']['get']['parameters'])->keyBy('name');
    $problemBody = $document['paths']['/admin/problems']['post']['requestBody']['content']['application/json']['schema']['allOf'][1];

    expect($schemas['ReviewQueueResource']['properties']['horizon_hours']['type'])->toBe('integer')
        ->and($queue['pattern']['properties']['id']['type'])->toBe('integer')
        ->and($queue['state']['properties']['stability']['type'])->toBe('number')
        ->and($queue['is_overdue']['type'])->toBe('boolean')
        ->and($report['pattern_state']['properties']['difficulty']['type'])->toBe('number')
        ->and($login['properties']['meta']['properties']['expires_at']['type'])->toBe(['string', 'null'])
        ->and($filters['page']['schema']['type'])->toBe('integer')
        ->and($filters['from']['schema'])->not->toHaveKey('format')
        ->and($problemBody['properties']['pattern_ids']['items']['type'])->toBe('integer');
});

it('types the problem of a report by where it came from', function (): void {
    $document = openApi();
    $problem = $document['components']['schemas']['ReportResource']['properties']['problem']['properties'];
    $reportBody = $document['paths']['/user/reports']['post']['requestBody']['content']['application/json']['schema']['allOf'][1];

    expect($problem['source']['enum'])->toBe(['catalog', 'external', 'custom'])
        ->and($problem['id']['type'])->toBe(['integer', 'null'])
        ->and($problem['url']['type'])->toBe(['string', 'null'])
        ->and($problem['platform']['enum'])->toBe(['leetcode', 'codeforces', 'atcoder', 'cses', 'other', null])
        ->and($reportBody['required'])->toBe(['pattern_id', 'result'])
        ->and($reportBody['properties'])->toHaveKeys(['problem_id', 'problem_url', 'problem_title']);
});

it('documents the link lookup and the candidate inbox', function (): void {
    $document = openApi();
    $lookup = $document['paths']['/user/problems/lookup']['get']['responses'];
    $inbox = $document['paths']['/admin/problem-candidates']['get']['responses']['200']['content']['application/json']['schema'];
    $candidate = $document['components']['schemas']['ProblemCandidateResource']['properties'];

    expect($lookup)->toHaveKeys(['200', '401', '422'])
        ->and($lookup['200']['content']['application/json']['schema']['properties']['data']['$ref'])->toBe('#/components/schemas/ProblemLookupResource')
        ->and($inbox['properties'])->toHaveKeys(['data', 'links', 'meta', 'message'])
        ->and($candidate['reporters']['type'])->toBe('integer')
        ->and($candidate['votes']['items']['properties']['votes']['type'])->toBe('integer')
        ->and($candidate['first_reported_at']['format'])->toBe('date-time');
});

dataset('problem resource examples', [
    'admin catalog' => ['/admin/problems', 'get', '200', '0.data.0'],
    'admin create' => ['/admin/problems', 'post', '201', '0.data'],
    'admin detail' => ['/admin/problems/{problem}', 'get', '200', '0.data'],
    'admin update' => ['/admin/problems/{problem}', 'patch', '200', '0.data'],
    'candidate approval' => ['/admin/problem-candidates/{candidate}/approve', 'post', '201', '0.data'],
    'user catalog' => ['/user/problems', 'get', '200', '0.data.0'],
    'user detail' => ['/user/problems/{problem}', 'get', '200', '0.data'],
    'link already in the catalog' => ['/user/problems/lookup', 'get', '200', '1.data.problem'],
    'pattern catalog' => ['/user/patterns', 'get', '200', '0.data.0.problems.0'],
    'pattern detail' => ['/user/patterns/{pattern}', 'get', '200', '0.data.problems.0'],
]);

it('mirrors every field of the problem resource in each example that returns one', function (string $path, string $method, string $status, string $problemInExamples): void {
    $document = openApi();
    $required = $document['components']['schemas']['ProblemResource']['required'];
    $examples = $document['paths'][$path][$method]['responses'][$status]['content']['application/json']['schema']['examples'];

    expect($required)->not->toBeEmpty()
        ->and(data_get($examples, $problemInExamples))->toHaveKeys($required);
})->with('problem resource examples');

it('documents the platform filter of the user problem catalog', function (): void {
    $parameters = collect(openApi()['paths']['/user/problems']['get']['parameters'])->keyBy('name');

    expect($parameters)->toHaveKey('platform')
        ->and($parameters['platform']['in'])->toBe('query')
        ->and($parameters['platform']['required'] ?? false)->toBeFalse();
});

/**
 * Properties and required keys of a schema, following references and `allOf` parts.
 *
 * @param  array<string, mixed>  $schema
 * @param  array<string, mixed>  $schemas
 * @return array{0: array<string, mixed>, 1: list<string>}
 */
function flattenSchema(array $schema, array $schemas): array
{
    while (isset($schema['$ref'])) {
        $schema = $schemas[basename($schema['$ref'])];
    }

    $properties = $schema['properties'] ?? [];
    $required = $schema['required'] ?? [];

    foreach ($schema['allOf'] ?? [] as $part) {
        [$partProperties, $partRequired] = flattenSchema($part, $schemas);
        $properties = [...$properties, ...$partProperties];
        $required = [...$required, ...$partRequired];
    }

    return [$properties, $required];
}

/**
 * The keys a schema requires that an example leaves out, following objects and lists down.
 *
 * @param  array<string, mixed>  $schema
 * @param  array<string, mixed>  $schemas
 * @return list<string>
 */
function missingRequiredKeys(mixed $example, array $schema, array $schemas, string $path): array
{
    while (isset($schema['$ref'])) {
        $schema = $schemas[basename($schema['$ref'])];
    }

    foreach (['anyOf', 'oneOf'] as $union) {
        if (isset($schema[$union])) {
            $branches = array_values(array_filter($schema[$union], fn (array $branch): bool => ($branch['type'] ?? null) !== 'null'));

            return $example === null || $branches === [] ? [] : missingRequiredKeys($example, $branches[0], $schemas, $path);
        }
    }

    if (! is_array($example)) {
        return [];
    }

    if (array_is_list($example)) {
        return isset($schema['items']) && $example !== []
            ? missingRequiredKeys($example[0], $schema['items'], $schemas, $path.'[]')
            : [];
    }

    [$properties, $required] = flattenSchema($schema, $schemas);
    $missing = [];

    foreach ($required as $key) {
        if (! array_key_exists($key, $example)) {
            $missing[] = "$path.$key";
        }
    }

    foreach ($example as $key => $value) {
        if (isset($properties[$key])) {
            $missing = [...$missing, ...missingRequiredKeys($value, $properties[$key], $schemas, "$path.$key")];
        }
    }

    return $missing;
}

it('mirrors every required key of the schema in each success example', function (): void {
    $document = openApi();
    $schemas = $document['components']['schemas'];
    $missing = [];

    foreach ($document['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            foreach ($operation['responses'] as $status => $response) {
                $schema = $response['content']['application/json']['schema'] ?? null;

                if ((int) $status < 200 || (int) $status >= 300 || $schema === null) {
                    continue;
                }

                foreach ($schema['examples'] ?? [] as $index => $example) {
                    $missing = [...$missing, ...missingRequiredKeys($example, $schema, $schemas, strtoupper($method)." $path {$status}[{$index}]")];
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

it('describes every query parameter, whether it comes from a rule or from an attribute', function (): void {
    $document = openApi();
    $undescribed = [];

    foreach ($document['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            foreach ($operation['parameters'] ?? [] as $parameter) {
                if ($parameter['in'] === 'query' && blank($parameter['description'] ?? null)) {
                    $undescribed[] = strtoupper($method)." $path {$parameter['name']}";
                }
            }
        }
    }

    $reports = collect($document['paths']['/user/reports']['get']['parameters'])->keyBy('name');

    expect($undescribed)->toBe([])
        ->and($reports['from']['description'])->toContain('inclusive')
        ->and($reports['to']['description'])->toContain('inclusive');
});

it('keeps the strength of a report example equal in its state and in its feedback', function (): void {
    $examples = openApi()['paths']['/user/reports']['post']['responses']['201']['content']['application/json']['schema']['examples'];

    expect($examples)->not->toBeEmpty();

    foreach ($examples as $example) {
        expect($example['meta']['strength'])->toBe($example['data']['strength']);
    }
});

it('documents the account refusals of the role middleware on every protected operation', function (): void {
    $document = openApi();
    $withoutAccountCases = [];

    foreach ($document['paths'] as $path => $operations) {
        if (! str_starts_with($path, '/user/') && ! str_starts_with($path, '/admin/')) {
            continue;
        }

        foreach ($operations as $method => $operation) {
            if (! str_contains($operation['responses']['403']['description'] ?? '', 'correo sin confirmar')) {
                $withoutAccountCases[] = strtoupper($method)." $path";
            }
        }
    }

    $meTypes = collect($document['paths']['/auth/me']['get']['responses']['403']['content']['application/problem+json']['schema']['examples'])
        ->pluck('type')
        ->map(fn (string $type): string => basename($type));

    expect($withoutAccountCases)->toBe([])
        ->and($meTypes->all())->toContain('account-inactive', 'email-not-verified');
});
