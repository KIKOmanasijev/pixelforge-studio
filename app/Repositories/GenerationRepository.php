<?php

namespace App\Repositories;

use App\Data\NewGenerationData;
use App\Data\PixelforgeGenerationData;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface GenerationRepository
{
    public function create(User $user, NewGenerationData $data, Money $estimatedCharge): Generation;

    /**
     * Find the generation a Pixelforge generation belongs to, by its Pixelforge id or by the
     * uuid we sent as metadata (a webhook can arrive before our create request returns).
     */
    public function findForPixelforgeGeneration(PixelforgeGenerationData $pixelforgeGeneration): ?Generation;

    /**
     * Apply changes to a generation while its row is locked, then save it, so concurrent
     * updates (webhooks, the create response, polling) are applied one at a time.
     *
     * @param  Closure(Generation): void  $changes
     */
    public function updateWithLock(Generation $generation, Closure $changes): Generation;

    /**
     * Mark a generation as checked, without changing anything else.
     */
    public function touch(Generation $generation): void;

    /**
     * How many generations Pixelforge has accepted and not finished yet.
     */
    public function countInFlight(): int;

    /**
     * @return LengthAwarePaginator<int, Generation>
     */
    public function paginateForUser(User $user, int $perPage): LengthAwarePaginator;

    /**
     * Unfinished generations that Pixelforge accepted but that have not been updated since the given time.
     *
     * @return Collection<int, Generation>
     */
    public function unfinishedNotUpdatedSince(CarbonInterface $since, int $limit): Collection;
}
