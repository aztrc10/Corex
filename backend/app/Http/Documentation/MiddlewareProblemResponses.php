<?php

namespace App\Http\Documentation;

use App\Exceptions\Problem;
use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Str;

final class MiddlewareProblemResponses implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $middleware = $routeInfo->route->gatherMiddleware();

        if ($this->hasMiddleware($middleware, 'role:')) {
            $this->addMissingResponse($operation, 403, 'La cuenta no puede acceder: rol incorrecto, desactivada o correo sin confirmar.');
        }

        if ($this->hasMiddleware($middleware, 'throttle:')) {
            $this->addMissingResponse($operation, 429, 'Límite de solicitudes excedido.');
        }
    }

    /** @param list<string> $middleware */
    private function hasMiddleware(array $middleware, string $prefix): bool
    {
        return collect($middleware)->contains(fn (string $name): bool => Str::startsWith($name, $prefix));
    }

    private function addMissingResponse(Operation $operation, int $status, string $description): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if ($response instanceof Response && (int) $response->code === $status) {
                return;
            }
        }

        $operation->addResponse(
            Response::make($status)
                ->setDescription($description)
                ->setContent(Problem::MEDIA_TYPE, Schema::fromType(new ObjectType)),
        );
    }
}
