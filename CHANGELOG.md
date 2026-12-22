# Changelog

All notable changes to `laravel-filament-flexible-blocks-asset-manager` will be documented in this file.

## v4.1.3 - 2026-12-22

### What's Changed

* Add opt-in uuid asset URLs and previews for private storage by @sevbesau in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/25
* Move the asset preview logic into an AssetPreviewColumn class by @sten in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/26

### New Contributors

* @sevbesau made their first contribution in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/25

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.1.2...v4.1.3

## v4.2.0 - Unreleased

### What's Changed

* Added opt-in `asset_route_key` config (`id` or `uuid`) for unguessable asset URLs. Needs the new `add_uuid_to_assets_table` migration and a backfill, see UPGRADE.md. Under `uuid` a numeric id returns 404.
* Added table previews through the asset route (`?conversion=thumbnail` or `?conversion=preview`) when `storage_visibility` is `private`. The configured gate applies to them.
* Fixed a served conversion using the mime type and file name of the original file, it now uses its own.
* Fixed the uuid column check staying cached as missing (or present) for the rest of a migrate or rollback run, it is now reset after migrations run.
* Fixed the private preview url dropping the media locale, so a translatable asset previews the file of its own language.
* Added `AssetPreviewColumn`, a table column class for the asset thumbnail and hover preview, replacing the `ViewColumn` with PHP logic in its view. If you published the `tables/columns/asset-preview` view, re-publish it: it now uses `$getThumbnailUrl()`, `$getPreviewUrl()`, `$isImage()` and `$getExtension()`.

## v4.1.2 - 2026-09-04

Add findAsset helper function
Add defaults to config
Fix test

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.1.1...v4.1.2

## v4.1.1 - 2026-07-15

### What's Changed

* Bumped filament dependency to v5 explicitly
* Bump actions/checkout from 6 to 7 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/24

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.1.0...v4.1.1

## v4.1.0 - 2026-04-28

### What's Changed

* Make asset controller more secure, avoid possible exploits with custom file name and fix streaming download
* Avoid browser execution of scriptable files. These will be force downloaded.
* Fix feof() null stream crash and broken response headers in AssetController by @AurelDemiri in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/23
* Bump ramsey/composer-install from 3 to 4 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/20
* Bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/21
* Feature/intlar 210 custom file name by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/19
* Bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/22

### New Contributors

* @AurelDemiri made their first contribution in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/23

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.0.2...v4.1.0

## v4.0.2 - 2026-02-25

### What's Changed

* Feature/asset table preview by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/17

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.0.1...v4.0.2

## v4.0.1 - 2026-02-17

- Fix column span of section in asset resource

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v4.0.0...v4.0.1

## v4.0.0 - 2026-02-17

Filament v4 & v5 support

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v3.0.2...v4.0.0

## v3.0.2 - 2026-02-17

- add unit & feature tests
- fix phpstan errors

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v3.0.1...v3.0.2

## v3.0.1 - 2026-02-16

- Fix AssetController when the file of the media does not exists
- Fix phpstan errors

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v3.0.0...v3.0.1

## v3.0.0 - 2026-02-16

Bump semver to match filament.
v3 of this package supports Filament v3.
v4 will be for Filament v4 & 5.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v1.1.0...v3.0.0

## v1.1.0 - 2026-02-09

### What's Changed

* Add asset view action and asset copy URL modal by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/14
  
* feat: add configurable navigation sort and FlexibleLocaleSwitcher   by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/15
  
* Bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/5
  
* Bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/6
  
* Bump aglipanci/laravel-pint-action from 2.5 to 2.6 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/7
  
* Bump actions/checkout from 4 to 5 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/8
  
* Bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/9
  
* Bump dependabot/fetch-metadata from 2.4.0 to 2.5.0 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/13
  
* Bump actions/checkout from 5 to 6 by @dependabot\[bot\] in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/12
  

### New Contributors

* @lukasdewijn made their first contribution in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/14

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v1.0.6...v1.1.0

## v1.0.6 - 2025-03-05

### What's Changed

* Bump dependabot/fetch-metadata from 2.2.0 to 2.3.0 by @dependabot in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/3
* Bump aglipanci/laravel-pint-action from 2.4 to 2.5 by @dependabot in https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/pull/4
* Bump PHP versions
* Fix esbuild security issue (non-critical)

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-blocks-asset-manager/compare/v1.0.5...v1.0.6

## v1.0.5 - 2024-11-18

- fix bug locale fallback asset download link

## v1.0.4 - 2024-11-18

Fix typing bug

## v1.0.3 - 2024-11-18

Fix bug with translatable asset media

## v1.0.1 - 2024-10-09

- Make navigation group translatable
- Add french translation

## v1.0.0 - 2024-10-09

First version of the asset manager

## 1.0.0 - 202X-XX-XX

- initial release
