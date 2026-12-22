# Upgrades

# v4.2.0

This is a minor release and everything in it is opt-in. The defaults are `asset_route_key` = `id` and `storage_visibility` = `public`, so nothing changes until you set them. There are two optional features: unguessable uuid asset URLs, and table previews served through the asset route when files are on a private disk.

## Switching asset URLs to uuid

Follow the steps in this order. Do not set the route key before the uuids are backfilled.

1. Publish and run the [`add_uuid_to_assets_table`](database/migrations/add_uuid_to_assets_table.php.stub) migration:

   ```
   php artisan vendor:publish --tag="filament-flexible-blocks-asset-manager-migrations"
   php artisan migrate
   ```

   The package keeps the result of checking whether the `uuid` column exists in the app cache, and forgets it when migrations run or a schema dump is loaded. Two things the migration cannot reach:
   - Servers that each have their own cache store (for example the `file` driver on several servers) keep the old result until you run `php artisan cache:clear` on each of them.
   - Long-running processes (queue workers, Octane, Horizon) also keep the result in memory. Restart them after the migration has run.

2. Backfill a uuid for every existing asset. New assets get one automatically once the column exists.

   ```php
   \Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset::whereNull('uuid')->eachById(fn ($asset) => $asset->forceFill(['uuid' => (string) \Illuminate\Support\Str::uuid()])->saveQuietly());
   ```

   Check that `Asset::whereNull('uuid')->count()` is 0. An asset without a uuid gets an id URL that returns 404 once the key is `uuid`.

3. Set `asset_route_key` to `uuid` in `config/filament-flexible-blocks-asset-manager.php`.

   With the `uuid` key the route is strict: a numeric id returns 404 and only the uuid resolves.

4. Find hard-coded `/asset/{id}` links and update them. Search for the asset route prefix (default `/asset/`) followed by digits, for example with the pattern `/asset/[0-9]+`, in:
   - the database: rich text fields, block content (JSON columns) and translatable fields.
   - Blade templates, Livewire views, mail templates and PHP code that build asset URLs by hand instead of through `Asset::getViewUrl()`.

   Replace each link with the uuid URL.

5. Redirect only the old links you cannot rewrite, such as links in newsletters, CRMs, other websites, bookmarks, documentation and sitemaps. Old id URLs return 404 under the `uuid` key, so a redirect mechanism in your project (for example a missing-page redirector) can catch them. For each of those assets, add a redirect from `/asset/{id}` and `/asset/{id}/{locale}` to the matching `/asset/{uuid}` and `/asset/{uuid}/{locale}` URL, using the prefix from `asset_route_prefix` if you changed it. Then flush any redirect cache your project uses.

   Do not create a redirect for every asset. Anyone can walk the ids and each redirect gives away the uuid, so every asset is guessable again. Every other old id should keep returning 404.

6. To roll back, set `asset_route_key` back to `id`. The uuid column and its values stay in place and are harmless, and id URLs work again. Uuid URLs return 404 under the `id` key.

## Previews from a private disk

Set `storage_visibility` to `private` to serve table previews through the package route instead of direct disk URLs. Previews are requested as `/asset/{key}?conversion=thumbnail` or `?conversion=preview`, and the configured `asset_authorisation` gate applies to them like it does to downloads.

The package does not move files for you. Moving existing files and conversions to the private disk is up to your project. A served conversion now uses its own mime type and file name instead of those of the original file.

# v4.1.0

Due to the addition of custom file names, we needed to add a new migration.
Publish the migration [`add_custom_file_name_to_assets_table`](database/migrations/add_custom_file_name_to_assets_table.php):

```
php artisan vendor:publish --tag="filament-flexible-blocks-asset-manager-migrations"
php artisan migrate
```
