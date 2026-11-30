<?php

namespace App\Facades;

use App\Data\NewGenerationData;
use App\Data\PixelforgeGenerationData;
use App\Data\PixelforgePricingData;
use App\Data\PixelforgeUsageData;
use App\Services\Pixelforge\PixelforgeClient;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PixelforgeGenerationData createGeneration(NewGenerationData $data, string $generationUuid)
 * @method static PixelforgeGenerationData findGeneration(string $id)
 * @method static PixelforgePricingData pricing()
 * @method static PixelforgeUsageData usage(CarbonInterface $startDate, CarbonInterface $endDate)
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
