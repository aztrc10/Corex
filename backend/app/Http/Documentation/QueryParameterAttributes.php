<?php

namespace App\Http\Documentation;

use Dedoc\Scramble\Attributes\MissingValue;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Scramble keeps the query parameter it infers from a FormRequest rule and drops a #[QueryParameter] of the
 * same name, so the description and example written there never reach the document. This copies them over.
 */
final class QueryParameterAttributes implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $action = $routeInfo->reflectionAction();

        if ($action === null) {
            return;
        }

        foreach ($action->getAttributes(QueryParameter::class) as $reflected) {
            $attribute = $reflected->newInstance();

            foreach ($operation->parameters as $parameter) {
                if (! $parameter instanceof Parameter || $parameter->in !== 'query' || $parameter->name !== $attribute->name) {
                    continue;
                }

                $parameter->description = $attribute->description ?? $parameter->description;

                if (! $attribute->example instanceof MissingValue) {
                    $parameter->example = $attribute->example;
                }
            }
        }
    }
}
