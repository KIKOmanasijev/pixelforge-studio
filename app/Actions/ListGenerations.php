<?php

namespace App\Actions;

use App\Models\Generation;
use App\Models\User;
use App\Repositories\GenerationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListGenerations
{
    private const int PER_PAGE = 12;

    public function __construct(private GenerationRepository $generations) {}

    /**
     * The user's generations, newest first.
     *
     * @return LengthAwarePaginator<int, Generation>
     */
    public function handle(User $user): LengthAwarePaginator
    {
        return $this->generations->paginateForUser($user, self::PER_PAGE);
    }
}
