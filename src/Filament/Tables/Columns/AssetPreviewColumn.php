<?php

namespace Statikbe\FilamentFlexibleBlocksAssetManager\Filament\Tables\Columns;

use Filament\Tables\Columns\Column;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Statikbe\FilamentFlexibleBlocksAssetManager\Models\Asset;

/**
 * Thumbnail of an asset that shows a larger preview on hover, or a file icon with the extension when there is no thumbnail.
 */
class AssetPreviewColumn extends Column
{
    protected string $view = 'laravel-filament-flexible-blocks-asset-manager::tables.columns.asset-preview';

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('');
    }

    public function getAsset(): ?Asset
    {
        $record = $this->getRecord();

        return $record instanceof Asset ? $record : null;
    }

    public function getMedia(): ?Media
    {
        return $this->getAsset()?->getLocalizedAssetMedia();
    }

    public function getThumbnailUrl(): ?string
    {
        return $this->getConversionUrl('thumbnail');
    }

    /**
     * The larger preview conversion, or the thumbnail when no preview was generated.
     */
    public function getPreviewUrl(): ?string
    {
        return $this->getConversionUrl('preview') ?? $this->getThumbnailUrl();
    }

    public function isImage(): bool
    {
        return str_starts_with($this->getMedia()->mime_type ?? '', 'image/');
    }

    public function getExtension(): ?string
    {
        return $this->getMedia()?->extension ?: null;
    }

    protected function getConversionUrl(string $conversion): ?string
    {
        $media = $this->getMedia();

        return $media ? $this->getAsset()?->getConversionUrl($media, $conversion) : null;
    }
}
