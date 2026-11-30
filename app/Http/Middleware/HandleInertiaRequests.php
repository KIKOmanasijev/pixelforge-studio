<?php

namespace App\Http\Middleware;

use App\Actions\GetCreditBalance;
use App\Enums\CreditPack;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(private readonly GetCreditBalance $getCreditBalance) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'can' => [
                'viewAdminReport' => $request->user()?->can('viewAdminReport') ?? false,
            ],
            'credits' => fn (): ?array => $this->credits($request),
        ];
    }

    /**
     * The user's available credits, how much unfinished generations hold, and the packs they can
     * buy, as decimal US dollar strings. Resolved lazily, so partial reloads that leave it out skip
     * the balance queries.
     *
     * @return array{balance: string, held: string, packs: list<array{value: int, amount: string}>}|null
     */
    private function credits(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $credits = $this->getCreditBalance->handle($user);

        return [
            'balance' => $credits->available->toDecimal(),
            'held' => $credits->held->toDecimal(),
            'packs' => array_map(fn (CreditPack $pack): array => [
                'value' => $pack->value,
                'amount' => $pack->amount()->toDecimal(),
            ], CreditPack::cases()),
        ];
    }
}
