<?php

namespace App\Http\Documentation;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;

final class ApiSchemaCorrections implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        if ($routeInfo->route->uri() !== 'api/user/reports') {
            return;
        }

        if ($routeInfo->method !== 'get') {
            return;
        }

        // The `date` validation rule accepts both YYYY-MM-DD and ISO date-times.
        foreach ($operation->parameters as $parameter) {
            if ($parameter instanceof Parameter && in_array($parameter->name, ['from', 'to'], true)) {
                $parameter->schema = Schema::fromType((new StringType)->nullable(true));
                $parameter->description = 'Fecha válida, por ejemplo YYYY-MM-DD o una fecha y hora ISO.';
                $parameter->example = $parameter->name === 'from' ? '2026-09-01' : '2026-09-30';
            }
        }
    }
}
