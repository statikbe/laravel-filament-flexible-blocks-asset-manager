<?php

use Illuminate\Support\Str;
use Statikbe\FilamentFlexibleBlocksAssetManager\Enums\AssetRouteKey;
use Statikbe\FilamentFlexibleBlocksAssetManager\FilamentFlexibleBlocksAssetManagerConfig;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

beforeEach(function () {
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();
    $this->uuidMigration = require __DIR__ . '/../../database/migrations/add_uuid_to_assets_table.php.stub';
    $this->uuidMigration->up();
    setupFakeStorage();
});

afterEach(fn () => FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache());

function assetUrl(string | int $key): string
{
    return route('filament-flexible-blocks-asset-manager.asset_index', ['assetId' => $key]);
}

it('serves by id when asset_route_key is id (default)', function () {
    $asset = createAsset(withMedia: true);

    $this->get(assetUrl($asset->id))->assertOk();
});

it('serves by uuid and 404s on the numeric id when asset_route_key is uuid', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');
    $asset = createAsset(withMedia: true);

    $this->get(assetUrl($asset->uuid))->assertOk();
    $this->get(assetUrl($asset->id))->assertNotFound();
});

it('404s on a malformed string on the uuid route', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');
    createAsset(withMedia: true);

    $this->get(assetUrl('not-a-uuid'))->assertNotFound();
});

it('falls back to id when the uuid column does not exist', function () {
    $asset = createAsset(withMedia: true);
    $this->uuidMigration->down();
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');

    expect($asset->getRouteKeyValue())->toBe($asset->id);
    $this->get(assetUrl($asset->id))->assertOk();
});

it('falls back to the id URL for an asset without a uuid', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');
    $asset = createAsset();
    Asset::whereKey($asset->id)->update(['uuid' => null]);

    expect($asset->fresh()->getViewUrl())->toContain('/' . $asset->id);
});

it('fills the uuid on create when the column exists', function () {
    expect(Str::isUuid(Asset::create(['name' => 'x'])->uuid))->toBeTrue();
});

it('generates view URLs with the uuid when the key is uuid', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');
    $asset = createAsset();

    expect($asset->getViewUrl())->toContain($asset->uuid);
});

it('returns the uuid route key enum when configured and the column exists', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Uuid);
});

it('accepts an enum instance in the config', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', AssetRouteKey::Uuid);

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Uuid);
});

it('returns the id route key enum for an unknown config value', function () {
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'slug');

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Id);
});

it('returns the id route key enum when the uuid column does not exist', function () {
    $this->uuidMigration->down();
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();
    config()->set('filament-flexible-blocks-asset-manager.asset_route_key', 'uuid');

    expect(FilamentFlexibleBlocksAssetManagerConfig::getAssetRouteKey())->toBe(AssetRouteKey::Id);
});

it('creates assets with a valid uuid and an integer key', function () {
    $asset = Asset::create(['name' => 'x']);

    expect(Str::isUuid($asset->uuid))->toBeTrue()
        ->and($asset->getKey())->toBeInt();
});

it('keeps an explicitly set uuid', function () {
    $uuid = (string) Str::uuid();

    expect(Asset::create(['name' => 'x', 'uuid' => $uuid])->uuid)->toBe($uuid);
});

it('does not write a uuid column when it is missing', function () {
    $this->uuidMigration->down();
    FilamentFlexibleBlocksAssetManagerConfig::forgetUuidColumnCache();

    expect(Asset::create(['name' => 'x'])->getAttributes())->not->toHaveKey('uuid');
});

it('404s on a uuid string on the id route instead of casting it to an id', function () {
    $asset = createAsset(withMedia: true);

    $this->get(assetUrl($asset->id . 'f3c9a1e-0000-4000-8000-000000000000'))->assertNotFound();
    $this->get(assetUrl($asset->uuid))->assertNotFound();
});
