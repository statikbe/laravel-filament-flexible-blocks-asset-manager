<?php

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

beforeEach(fn () => setupFakeStorage());

function createImageAsset(): Asset
{
    $image = imagecreatetruecolor(40, 40);
    ob_start();
    imagepng($image);
    $png = ob_get_clean();

    $asset = Asset::create(['name' => 'Image Asset']);
    $asset->addMediaFromString($png)
        ->usingFileName('image.png')
        ->toMediaCollection($asset->getAssetCollection());

    return $asset->fresh();
}

it('returns the media library url for public visibility (default)', function () {
    $asset = createImageAsset();
    $media = $asset->getLocalizedAssetMedia();

    expect($asset->getConversionUrl($media, 'thumbnail'))->toBe($media->getUrl('thumbnail'));
});

it('returns the package route url with the conversion for private visibility', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    $asset = createImageAsset();

    $url = $asset->getConversionUrl($asset->getLocalizedAssetMedia(), 'thumbnail');

    expect($url)->toContain('/asset/')->toContain('conversion=thumbnail');
});

it('returns null when the conversion is not generated', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    $asset = createAsset(withMedia: true);

    expect($asset->getConversionUrl($asset->getLocalizedAssetMedia(), 'thumbnail'))->toBeNull();
});

it('serves the thumbnail through the route for an authorised user on a private disk', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    setupFilamentPanel();
    setupAssetAuthorisationGate(allows: true);
    $asset = createImageAsset();

    $response = $this->get($asset->getConversionUrl($asset->getLocalizedAssetMedia(), 'thumbnail'));

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('image/');
});

it('applies the configured gate to the preview route', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    setupAssetAuthorisationGate(allows: false);
    $asset = createImageAsset();

    $this->get($asset->getConversionUrl($asset->getLocalizedAssetMedia(), 'thumbnail'))->assertForbidden();
});

function replaceThumbnail(Asset $asset, string $contents): string
{
    $media = $asset->getLocalizedAssetMedia();
    Storage::disk($media->conversions_disk)->put($media->getPathRelativeToRoot('thumbnail'), $contents);

    return $asset->getConversionUrl($media, 'thumbnail');
}

it('serves a conversion with its own mime type and an inline disposition', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    setupFilamentPanel();
    setupAssetAuthorisationGate(allows: true);
    $asset = createImageAsset();
    $asset->getLocalizedAssetMedia()->update(['mime_type' => 'application/pdf', 'file_name' => 'doc.pdf']);
    $image = imagecreatetruecolor(10, 10);
    ob_start();
    imagejpeg($image);
    $url = replaceThumbnail($asset->fresh(), ob_get_clean());

    $response = $this->get($url);

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline;');
});

it('keeps the original mime type and disposition when no conversion is requested', function () {
    $asset = createImageAsset();

    $response = $this->get(route('filament-flexible-blocks-asset-manager.asset_index', ['assetId' => $asset->id]));

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline;')->toContain('image.png');
});

function addLocalizedImage(Asset $asset, string $locale, int $size): Media
{
    $image = imagecreatetruecolor($size, $size);
    ob_start();
    imagepng($image);

    return $asset->addMediaFromString(ob_get_clean())
        ->usingFileName("image-{$locale}.png")
        ->withCustomProperties(['locale' => $locale])
        ->toMediaCollection($asset->getAssetCollection());
}

it('keeps the media locale in the private preview url and serves that locale conversion', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    setupTranslatableAssets();
    setupFilamentPanel();
    setupAssetAuthorisationGate(allows: true);
    $asset = Asset::create(['name' => ['nl' => 'Test NL', 'fr' => 'Test FR']]);
    addLocalizedImage($asset, 'nl', 20);
    $frMedia = addLocalizedImage($asset, 'fr', 40);

    $url = $asset->fresh()->getConversionUrl($frMedia->fresh(), 'thumbnail');
    $response = $this->get($url);

    expect($url)->toContain('/fr?conversion=thumbnail');
    $response->assertOk();
    expect($response->streamedContent())->toBe(Storage::disk($frMedia->conversions_disk)->get($frMedia->getPathRelativeToRoot('thumbnail')));
});

it('adds no locale segment to the private preview url of a media without a locale', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    $asset = createImageAsset();

    expect($asset->getConversionUrl($asset->getLocalizedAssetMedia(), 'thumbnail'))
        ->toBe(route('filament-flexible-blocks-asset-manager.asset_index', ['assetId' => $asset->id]) . '?conversion=thumbnail');
});

it('forces download for a conversion that resolves to an html mime type', function () {
    config()->set('filament-flexible-blocks-asset-manager.storage_visibility', 'private');
    setupFilamentPanel();
    setupAssetAuthorisationGate(allows: true);
    $asset = createImageAsset();
    $url = replaceThumbnail($asset, '<html><body><script>alert(1)</script></body></html>');

    $response = $this->get($url);

    expect($response->headers->get('Content-Type'))->toStartWith('text/html')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
});
