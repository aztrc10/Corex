<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('never seeds the demo accounts outside local and testing', function (): void {
    $this->app['env'] = 'production';

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(User::query()->whereIn('email', ['admin@corex.test', 'user@corex.test'])->exists())->toBeFalse();
});

it('seeds the demo accounts in local', function (): void {
    $this->app['env'] = 'local';

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(User::query()->where('email', 'admin@corex.test')->value('role'))->toBe('admin');
});
