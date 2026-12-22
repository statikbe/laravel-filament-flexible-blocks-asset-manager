<?php

use Livewire\Livewire;
use Statikbe\FilamentFlexibleBlocksAssetManager\Filament\Resources\AssetResource\Pages\ListAssets;
use Statikbe\FilamentFlexibleBlocksAssetManager\Filament\Tables\Columns\AssetPreviewColumn;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

beforeEach(fn () => setupFakeStorage());

function createPreviewImageAsset(): Asset
{
    $image = imagecreatetruecolor(40, 40);
    ob_start();
    imagepng($image);

    $asset = Asset::create(['name' => 'Image Asset']);
    $asset->addMediaFromString(ob_get_clean())
        ->usingFileName('image.png')
        ->toMediaCollection($asset->getAssetCollection());

    return $asset->fresh();
}

function previewColumn(Asset $asset): AssetPreviewColumn
{
    return AssetPreviewColumn::make('preview')->record($asset);
}

it('has an empty label', function () {
    expect(AssetPreviewColumn::make('preview')->getLabel())->toBe('');
});

it('returns the thumbnail and preview urls of an image', function () {
    $asset = createPreviewImageAsset();
    $media = $asset->getLocalizedAssetMedia();
    $column = previewColumn($asset);

    expect($column->getThumbnailUrl())->toBe($asset->getConversionUrl($media, 'thumbnail'))
        ->and($column->getPreviewUrl())->toBe($asset->getConversionUrl($media, 'preview') ?? $column->getThumbnailUrl())
        ->and($column->isImage())->toBeTrue();
});

it('falls back to the thumbnail when there is no preview conversion', function () {
    $asset = createPreviewImageAsset();
    $media = $asset->getLocalizedAssetMedia();
    $media->generated_conversions = ['thumbnail' => true];
    $media->save();

    $column = previewColumn($asset->fresh());

    expect($column->getPreviewUrl())->toBe($column->getThumbnailUrl())->not->toBeNull();
});

it('returns no urls and the extension for a file without conversions', function () {
    $column = previewColumn(createAsset(withMedia: true));

    expect($column->getThumbnailUrl())->toBeNull()
        ->and($column->getPreviewUrl())->toBeNull()
        ->and($column->isImage())->toBeFalse()
        ->and($column->getExtension())->toBe('pdf');
});

it('returns nothing for an asset without media', function () {
    $column = previewColumn(Asset::create(['name' => 'Empty']));

    expect($column->getMedia())->toBeNull()
        ->and($column->getThumbnailUrl())->toBeNull()
        ->and($column->getExtension())->toBeNull();
});

it('renders the thumbnail in the asset table', function () {
    setupFilamentPanel();
    $asset = createPreviewImageAsset();

    Livewire::test(ListAssets::class)
        ->assertSee(previewColumn($asset)->getThumbnailUrl(), escape: false);
});

it('renders the file extension for a file without a thumbnail in the asset table', function () {
    setupFilamentPanel();
    createAsset(withMedia: true);

    Livewire::test(ListAssets::class)
        ->assertSeeHtml('text-transform: uppercase; margin-top: 0.25rem;">')
        ->assertSee('pdf');
});
