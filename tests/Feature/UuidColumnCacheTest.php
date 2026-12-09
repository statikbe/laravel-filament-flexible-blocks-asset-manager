<?php

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Schema;
use Statikbe\FilamentFlexibleBlocksAssetManager\FilamentFlexibleBlocksAssetManagerConfig;

beforeEach(function () {
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();
    $this->uuidMigration = require __DIR__ . '/../../database/migrations/add_uuid_to_assets_table.php.stub';
});

afterEach(function () {
    if (Schema::hasColumn('assets', 'uuid')) {
        $this->uuidMigration->down();
    }
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();
});

it('drops the cached missing column when a migration run ends', function () {
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeFalse();
    $this->uuidMigration->up();

    event(new MigrationsEnded('up'));

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue();
});

it('drops the cached column after a single migration ends', function () {
    $this->uuidMigration->up();
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue();
    $this->uuidMigration->down();

    event(new MigrationEnded($this->uuidMigration, 'down'));

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeFalse();
});
