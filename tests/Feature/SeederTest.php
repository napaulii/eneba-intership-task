<?php

use App\Models\DigitalKey;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds the catalog and a demo account in local/testing environments', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Product::count())->toBeGreaterThanOrEqual(15)
        ->and(User::where('email', 'test@example.com')->exists())->toBeTrue();
});

it('never creates the well-known demo account on a production deployment', function () {
    $this->app['env'] = 'production';

    // Run the class directly: the db:seed command itself refuses to run in production without --force.
    $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->run();

    expect(Product::count())->toBeGreaterThanOrEqual(15)
        ->and(User::count())->toBe(0);
});

it('can be run repeatedly without duplicating data', function () {
    $this->seed(DatabaseSeeder::class);
    $counts = [Product::count(), Offer::count(), DigitalKey::count()];

    $this->seed(DatabaseSeeder::class);

    expect([Product::count(), Offer::count(), DigitalKey::count()])->toBe($counts);
});
