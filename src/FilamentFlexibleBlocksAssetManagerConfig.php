<?php

namespace Statikbe\FilamentFlexibleBlocksAssetManager;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Statikbe\FilamentFlexibleBlocksAssetManager\Enums\AssetRouteKey;
use Statikbe\FilamentFlexibleBlocksAssetManager\Filament\Resources\AssetResource;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;
use Throwable;

class FilamentFlexibleBlocksAssetManagerConfig
{
    private const UUID_COLUMN_CACHE_KEY = 'filament-flexible-blocks-asset-manager.has-uuid-column';

    /** @var array<string, bool> per connection and table, so a request checks at most once */
    private static array $hasUuidColumn = [];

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

        if ($routeKey !== AssetRouteKey::Uuid) {
            return AssetRouteKey::Id;
        }

        // a cached "missing" can be stale (e.g. a per-server cache filled before the migration ran),
        // so confirm it against the schema before falling back to enumerable ids
        return self::hasUuidColumn() || self::hasUuidColumn(fresh: true) ? AssetRouteKey::Uuid : AssetRouteKey::Id;
    }

    /**
     * Whether the opt-in uuid column exists on the asset model's table and connection.
     * Kept in the app cache because the schema rarely changes; the service provider
     * forgets it when migrations run or a schema dump is loaded.
     */
    public static function hasUuidColumn(?Model $model = null, bool $fresh = false): bool
    {
        $model ??= new (self::getModel());
        $connection = $model->getConnectionName() ?? config('database.default');
        $table = $model->getTable();
        $key = self::UUID_COLUMN_CACHE_KEY . ".{$connection}.{$table}";

        if (! $fresh && isset(self::$hasUuidColumn[$key])) {
            return self::$hasUuidColumn[$key];
        }

        $check = fn (): bool => Schema::connection($connection)->hasColumn($table, 'uuid');

        if ($fresh) {
            $hasColumn = $check();

            try {
                Cache::forever($key, (int) $hasColumn);
            } catch (Throwable) {
            }

            return self::$hasUuidColumn[$key] = $hasColumn;
        }

        try {
            // stored as an int, because a cached false cannot be told apart from a miss in every store
            $hasColumn = (bool) Cache::rememberForever($key, fn () => (int) $check());
        } catch (Throwable) {
            // no usable cache store (e.g. the database cache table does not exist yet)
            $hasColumn = $check();
        }

        return self::$hasUuidColumn[$key] = $hasColumn;
    }

    public static function forgetUuidColumnCache(): void
    {
        foreach (array_keys(self::$hasUuidColumn) as $key) {
            self::forgetCachedValue($key);
        }
        self::$hasUuidColumn = [];

        // also clear the key of the configured model when this process never checked it
        try {
            $model = new (self::getModel());
            self::forgetCachedValue(self::UUID_COLUMN_CACHE_KEY . '.' . ($model->getConnectionName() ?? config('database.default')) . '.' . $model->getTable());
        } catch (Throwable) {
        }
    }

    private static function forgetCachedValue(string $key): void
    {
        try {
            Cache::forget($key);
        } catch (Throwable) {
            // the cache store can be gone mid-migration (e.g. a rollback that drops the cache table)
        }
    }

    public static function getConfig($key = null, $default = null)
    {
        return config('filament-flexible-blocks-asset-manager.' . $key, $default);
    }
}
