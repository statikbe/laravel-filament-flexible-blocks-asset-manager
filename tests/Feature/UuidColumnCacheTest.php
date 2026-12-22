<?php

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\SchemaLoaded;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Statikbe\FilamentFlexibleBlocksAssetManager\Enums\AssetRouteKey;
use Statikbe\FilamentFlexibleBlocksAssetManager\FilamentFlexibleBlocksAssetManagerConfig;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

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

it('keeps the column check in the app cache across processes', function () {
    $this->uuidMigration->up();
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue();

    // a new process starts with an empty static, but the schema is not asked again
    (fn () => self::$hasUuidColumn = [])->call(new FilamentFlexibleBlocksAssetManagerConfig);
    DB::enableQueryLog();
    DB::flushQueryLog();

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue()
        ->and(DB::getQueryLog())->toBeEmpty();
});

it('drops the cached column when a schema dump is loaded', function () {
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeFalse();
    $this->uuidMigration->up();

    event(new SchemaLoaded(DB::connection(), 'schema.sql'));

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue();
});

it('checks the table of a custom asset model', function () {
    Schema::create('cms_assets', fn (Blueprint $table) => $table->id());
    $model = new class extends Asset
    {
        protected $table = 'cms_assets';
    };

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn($model))->toBeFalse();

    Schema::drop('cms_assets');
    Schema::create('cms_assets', fn (Blueprint $table) => $table->uuid('uuid'));
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();

    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn($model))->toBeTrue();
    Schema::drop('cms_assets');
});

it('does not fall back to ids on a stale cached missing column when uuid is configured', function () {
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeFalse();
    // migrated without the events reaching this cache, e.g. on another server
    $this->uuidMigration->up();
    (fn () => self::$hasUuidColumn = [])->call(new FilamentFlexibleBlocksAssetManagerConfig);
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Uuid)
        ->and(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeTrue();
});

it('keeps the cached missing column without a schema query when the key is id', function () {
    expect(FilamentFlexibleBlocksAssetManagerConfig::hasUuidColumn())->toBeFalse();
    (fn () => self::$hasUuidColumn = [])->call(new FilamentFlexibleBlocksAssetManagerConfig);
    DB::enableQueryLog();
    DB::flushQueryLog();

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Id)
        ->and(DB::getQueryLog())->toBeEmpty();
});
