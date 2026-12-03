<?php

namespace Statikbe\FilamentFlexibleBlocksAssetManager;

use Illuminate\Support\Facades\Schema;
use Statikbe\FilamentFlexibleBlocksAssetManager\Enums\AssetRouteKey;
use Statikbe\FilamentFlexibleBlocksAssetManager\Filament\Resources\AssetResource;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

class FilamentFlexibleBlocksAssetManagerConfig
{
    private static ?bool $hasUuidColumn = null;

    public static function hasTranslatableAssets(): bool
    {
        return self::getConfig('translatable_assets', false);
    }

    public static function getAssetAuthorisationGate(): ?string
    {
        return self::getConfig('asset_authorisation.gate');
    }

    public static function getAssetAuthorisationPolicy(): ?string
    {
        return self::getConfig('asset_authorisation.policy');
    }

    public static function getAssetMiddleware(): ?string
    {
        return self::getConfig('asset_authorisation.middleware');
    }

    public static function getStorageDisk(): ?string
    {
        return self::getConfig('storage_disk');
    }

    public static function getStorageDirectory(): ?string
    {
        return self::getConfig('storage_directory');
    }

    public static function getStorageVisibility(): ?string
    {
        return self::getConfig('storage_visibility') ?? 'public';
    }

    public static function getAcceptedFileTypes(): array
    {
        return self::getConfig('accepted_file_types') ?? [];
    }

    public static function getImageEditor(): ?array
    {
        return self::getConfig('image_editor', null);
    }

    public static function getNavigationGroup(): ?string
    {
        return self::getConfig('navigation_group') ?? trans('filament-flexible-blocks-asset-manager::filament-flexible-blocks-asset-manager.navigation_group');
    }

    public static function getNavigationSort(): ?int
    {
        return self::getConfig('navigation_sort');
    }

    /**
     * @return class-string<Asset>
     */
    public static function getModel(): string
    {
        return self::getConfig('model', Asset::class);
    }

    /**
     * @return class-string<AssetResource>
     */
    public static function getResource(): string
    {
        return self::getConfig('resource', AssetResource::class);
    }

    public static function getAssetRoutePrefix(): ?string
    {
        return self::getConfig('asset_route_prefix', '/asset');
    }

    /**
     * Uuid only when configured and the opt-in migration has been run, otherwise Id (also for unknown values).
     */
    public static function getAssetRouteKey(): AssetRouteKey
    {
        $configured = self::getConfig('asset_route_key', 'id');
        $routeKey = $configured instanceof AssetRouteKey ? $configured : AssetRouteKey::tryFrom((string) $configured);

        return $routeKey === AssetRouteKey::Uuid && self::hasUuidColumn() ? AssetRouteKey::Uuid : AssetRouteKey::Id;
    }

    public static function hasUuidColumn(): bool
    {
        return self::$hasUuidColumn ??= Schema::hasColumn('assets', 'uuid');
    }

    public static function forgetUuidColumnCache(): void
    {
        self::$hasUuidColumn = null;
    }

    public static function getConfig($key = null, $default = null)
    {
        return config('filament-flexible-blocks-asset-manager.' . $key, $default);
    }
}
