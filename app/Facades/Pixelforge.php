<?php

namespace App\Facades;

use App\Data\NewGenerationData;
use App\Data\PixelforgeGenerationData;
use App\Data\PixelforgePricingData;
use App\Services\Pixelforge\PixelforgeClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PixelforgeGenerationData createGeneration(NewGenerationData $data, string $generationUuid)
 * @method static PixelforgeGenerationData findGeneration(string $id)
 * @method static PixelforgePricingData pricing()
 *
 * @see PixelforgeClient
 */
final class Pixelforge extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PixelforgeClient::class;
    }
}
