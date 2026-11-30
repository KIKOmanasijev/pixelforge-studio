<?php

namespace App\Repositories;

use App\Data\NewGenerationData;
use App\Data\PixelforgeGenerationData;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentGenerationRepository implements GenerationRepository
{
    public function create(User $user, NewGenerationData $data, Money $estimatedCharge): Generation
    {
        return $user->generations()->create([
            'status' => GenerationStatus::Queued,
            'prompt' => $data->prompt,
            'size' => $data->size,
            'quality' => $data->quality,
            'reference_images' => $data->referenceImages,
            'estimated_charge' => $estimatedCharge,
        ]);
    }

    public function findForPixelforgeGeneration(PixelforgeGenerationData $pixelforgeGeneration): ?Generation
    {
        return Generation::query()
            ->where('pixelforge_id', $pixelforgeGeneration->id)
            ->when($pixelforgeGeneration->generationUuid(), fn (Builder $query, string $uuid) => $query->orWhere('uuid', $uuid))
            ->first();
    }

    public function updateWithLock(Generation $generation, Closure $changes): Generation
    {
        return DB::transaction(function () use ($generation, $changes): Generation {
            $lockedGeneration = Generation::query()->lockForUpdate()->findOrFail($generation->id);

            $changes($lockedGeneration);
            $lockedGeneration->save();

            return $lockedGeneration;
        });
    }

    public function touch(Generation $generation): void
    {
        $generation->touch();
    }

    public function countInFlight(): int
    {
        return $this->unfinished()->whereNotNull('pixelforge_id')->count();
    }

    public function paginateForUser(User $user, int $perPage): LengthAwarePaginator
    {
        return $user->generations()
            ->latest()
            ->latest('id')
            ->paginate($perPage);
    }

    public function unfinishedNotUpdatedSince(CarbonInterface $since, int $limit): Collection
    {
        return $this->unfinished()
            ->whereNotNull('pixelforge_id')
            ->where('updated_at', '<', $since)
            ->oldest('updated_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Builder<Generation>
     */
    private function unfinished(): Builder
    {
        return Generation::query()->whereIn('status', [GenerationStatus::Queued, GenerationStatus::Processing]);
    }
}
