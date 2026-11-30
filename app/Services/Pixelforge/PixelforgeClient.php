<?php

namespace App\Services\Pixelforge;

use App\Data\NewGenerationData;
use App\Data\PixelforgeGenerationData;
use App\Data\PixelforgePricingData;
use App\Data\PixelforgeUsageData;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final readonly class PixelforgeClient
{
    public function __construct(
        #[Config('services.pixelforge.url')] private string $baseUrl,
        #[Config('services.pixelforge.key')] private string $apiKey,
    ) {}

    /**
     * Submit a generation. Our generation's uuid is sent as the Idempotency-Key, so a retried
     * request returns the generation Pixelforge already created instead of creating (and billing)
     * a second one. It is also sent as metadata, so webhooks can be matched to our generation.
     *
     * @throws PixelforgeException
     */
    public function createGeneration(NewGenerationData $data, string $generationUuid): PixelforgeGenerationData
    {
        $response = $this->send(fn (PendingRequest $request): Response => $request
            ->withHeaders(['Idempotency-Key' => $generationUuid])
            ->post('generations', [
                'prompt' => $data->prompt,
                'size' => $data->size->value,
                'quality' => $data->quality->value,
                'reference_images' => $data->referenceImages,
                'metadata' => [PixelforgeGenerationData::GENERATION_UUID_KEY => $generationUuid],
            ]));

        return PixelforgeGenerationData::fromArray($response->json());
    }

    /**
     * @throws PixelforgeException
     */
    public function findGeneration(string $id): PixelforgeGenerationData
    {
        $response = $this->send(fn (PendingRequest $request): Response => $request->get("generations/{$id}"));

        return PixelforgeGenerationData::fromArray($response->json());
    }

    /**
     * The current rates and token rules, used for estimates. They rarely change, so they are
     * refreshed every 10 minutes, and the last known pricing is used for up to a day if Pixelforge is down.
     *
     * @throws PixelforgeException
     */
    public function pricing(): PixelforgePricingData
    {
        $pricing = Cache::flexible('pixelforge.pricing', [600, 86400], fn (): mixed => $this
            ->send(fn (PendingRequest $request): Response => $request->get('pricing'))
            ->json());

        return PixelforgePricingData::fromArray($pricing);
    }

    /**
     * What Pixelforge billed for this API key on each UTC day from the start date to the end date,
     * inclusive (at most 92 days). Each range is cached for a minute, so reloading the admin report
     * stays close to live without spending the account's 60 requests a minute. Failures are not cached.
     *
     * @throws PixelforgeException also when the response does not have the documented shape.
     */
    public function usage(CarbonInterface $startDate, CarbonInterface $endDate): PixelforgeUsageData
    {
        $query = ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()];

        $usage = Cache::remember("pixelforge.usage.{$query['start_date']}.{$query['end_date']}", 60, function () use ($query): array {
            $response = $this->send(fn (PendingRequest $request): Response => $request->get('usage', $query));
            $usage = $response->json();

            try {
                PixelforgeUsageData::fromArray(is_array($usage) ? $usage : []);
            } catch (InvalidArgumentException $exception) {
                throw PixelforgeException::invalidResponse($response, $exception);
            }

            return $usage;
        });

        return PixelforgeUsageData::fromArray($usage);
    }

    /**
     * @param  Closure(PendingRequest): Response  $callback
     *
     * @throws PixelforgeException
     */
    private function send(Closure $callback): Response
    {
        $request = Http::baseUrl($this->baseUrl)
            ->withToken($this->apiKey)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15);

        try {
            $response = $callback($request);
        } catch (ConnectionException $exception) {
            throw PixelforgeException::connectionFailed($exception);
        }

        if ($response->failed()) {
            throw PixelforgeException::fromResponse($response);
        }

        return $response;
    }
}
