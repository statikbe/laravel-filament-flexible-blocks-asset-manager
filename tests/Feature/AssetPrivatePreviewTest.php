<?php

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
