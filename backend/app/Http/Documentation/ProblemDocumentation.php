<?php

namespace App\Http\Documentation;

use App\Exceptions\Problem;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Support\Generator\Combined\AllOf;
use Dedoc\Scramble\Support\Generator\Header;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;

/**
 * Scramble document transformer that types every error as an RFC 9457 problem detail.
 *
 * Controller attributes only carry examples; this gives each `application/problem+json` response a
 * reusable schema (`Problem`, `ValidationProblem` or `RateLimitProblem`, picked by status), rewrites
 * Scramble's built-in framework responses to the envelope the API really sends, and documents the
 * `Retry-After` header on every 429.
 */
final class ProblemDocumentation
{
    /**
     * PHPDoc type for success envelopes that carry no resource, for `#[Response(type: ...)]`.
     */
    public const EMPTY_ENVELOPE = 'array{message: string, data: null, meta: object}';

    /**
     * Framework responses Scramble adds on its own (keyed by class), with the API's Spanish description.
     *
     * @var array<string, string>
     */
    private const FRAMEWORK_RESPONSES = [
        'ValidationException' => 'Los datos enviados no son válidos.',
        'AuthenticationException' => 'El token no fue enviado o ya no es válido.',
        'AuthorizationException' => 'No tienes permisos para acceder a este recurso.',
    ];

    public function __invoke(OpenApi $openApi): void
    {
        $components = $openApi->components;

        $problem = $components->addSchema('Problem', Schema::fromType($this->problemType()));
        $schemas = [
            'default' => $problem,
            '422' => $components->addSchema('ValidationProblem', Schema::fromType(
                (new AllOf)->setItems([$problem, $this->extension('errors', $this->errorsType())]),
            )),
            '429' => $components->addSchema('RateLimitProblem', Schema::fromType(
                (new AllOf)->setItems([$problem, $this->extension('retry_after', (new IntegerType)->setDescription('Segundos que faltan para poder reintentar.'))]),
            )),
        ];

        foreach ($components->responses as $key => $response) {
            if ($response instanceof Response) {
                $this->normalizeExamples($response);
            }

            $name = class_basename($key);
            $description = self::FRAMEWORK_RESPONSES[$name] ?? null;

            if ($description !== null && $response instanceof Response) {
                $response->setDescription($description);
                $response->content[Problem::MEDIA_TYPE] ??= Schema::fromType(new ObjectType);
                $this->typeProblem($response, $this->schemaFor((string) $this->frameworkStatus($name), $schemas));
            }
        }

        foreach ($openApi->paths as $path) {
            foreach ($path->operations as $operation) {
                $this->addServerError($operation);

                foreach ($operation->responses ?? [] as $response) {
                    if ($response instanceof Response) {
                        $this->normalizeExamples($response);
                    }

                    if ($response instanceof Response && isset($response->content[Problem::MEDIA_TYPE])) {
                        $this->typeProblem($response, $this->schemaFor((string) $response->code, $schemas));
                    }
                }
            }
        }
    }

    /**
     * Any operation can fail unexpectedly; the fallback renderer answers that as a generic 500 problem.
     */
    private function addServerError(Operation $operation): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && (string) $response->code === '500') {
                return;
            }
        }

        $operation->addResponse(
            Response::make(500)
                ->setDescription('Error inesperado del servidor; la respuesta no incluye detalles internos.')
                ->setContent(Problem::MEDIA_TYPE, Schema::fromType((new ObjectType)->examples([[
                    'type' => Problem::NAMESPACE.'server-error',
                    'title' => 'Error interno',
                    'status' => 500,
                    'detail' => 'Ocurrió un error inesperado. Inténtalo de nuevo más tarde.',
                ]]))),
        );
    }

    private function normalizeExamples(Response $response): void
    {
        // Schema examples are JSON instances, not the named Example Objects used by media types.
        foreach ($response->content as $schema) {
            $type = $schema instanceof Schema ? $schema->type : $schema;
            $type->examples(array_map(
                fn (mixed $example): mixed => $example instanceof Example ? $example->value : $example,
                $type->examples,
            ));
        }
    }

    private function typeProblem(Response $response, Reference $schema): void
    {
        $current = $response->content[Problem::MEDIA_TYPE];
        $examples = $current instanceof Schema ? $current->type->examples : $current->examples;

        $typed = clone $schema;
        $typed->examples($examples);

        // An error never answers plain JSON, even where Scramble inferred a framework response.
        $response->content = [Problem::MEDIA_TYPE => Schema::fromType($typed)];

        if ((string) $response->code === '429') {
            $response->addHeader('Retry-After', new Header(
                description: 'Segundos que faltan para poder reintentar; coincide con `retry_after`.',
                required: true,
                schema: Schema::fromType(new IntegerType),
            ));
        }
    }

    /**
     * @param  array<string, Reference>  $schemas
     */
    private function schemaFor(string $status, array $schemas): Reference
    {
        return $schemas[$status] ?? $schemas['default'];
    }

    private function frameworkStatus(string $name): int
    {
        return match ($name) {
            'ValidationException' => 422,
            'AuthenticationException' => 401,
            default => 403,
        };
    }

    private function problemType(): ObjectType
    {
        $type = new ObjectType;
        $type->addProperty('type', (new StringType)->format('uri')->setDescription('Tipo del problema, bajo `'.Problem::NAMESPACE.'`.'));
        $type->addProperty('title', (new StringType)->setDescription('Resumen del tipo; no cambia entre ocurrencias.'));
        $type->addProperty('status', (new IntegerType)->setDescription('Código HTTP; siempre igual al de la respuesta.'));
        $type->addProperty('detail', (new StringType)->setDescription('Explicación de esta ocurrencia.'));
        $type->setRequired(['type', 'title', 'status', 'detail']);

        return $type;
    }

    private function errorsType(): ObjectType
    {
        return (new ObjectType)
            ->additionalProperties((new ArrayType)->setItems(new StringType))
            ->setDescription('Mensajes de validación por campo.');
    }

    private function extension(string $name, Type $type): ObjectType
    {
        $extension = new ObjectType;
        $extension->addProperty($name, $type);
        $extension->setRequired([$name]);

        return $extension;
    }
}
