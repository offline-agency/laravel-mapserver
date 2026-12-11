<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\MapServerManager;

it('can be included again without redeclaring mapserver()', function () {
    // Composer loads src/helpers.php once; a second include (for example a
    // consumer that requires it explicitly) must hit the function_exists guard.
    require __DIR__.'/../../src/helpers.php';

    expect(function_exists('mapserver'))->toBeTrue()
        ->and(mapserver())->toBeInstanceOf(MapServerManager::class);
});
