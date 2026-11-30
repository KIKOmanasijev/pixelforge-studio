<?php

use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Fake GET /v1/usage for exactly this range. Days left out had no usage, as Pixelforge reports them.
 *
 * @param  array<string, array{generations: int, cost_usd: string}>  $usage  Keyed by date.
 */
function fakePixelforgeUsage(string $startDate, string $endDate, array $usage = []): void
{
    $tokens = ['input_text_tokens' => 0, 'input_image_tokens' => 0, 'output_tokens' => 0, 'reasoning_tokens' => 0];
    $days = [];
    $totalGenerations = 0;
    $totalNanodollars = 0;

    for ($day = CarbonImmutable::parse($startDate); $day->lte(CarbonImmutable::parse($endDate)); $day = $day->addDay()) {
        $dayUsage = $usage[$day->toDateString()] ?? ['generations' => 0, 'cost_usd' => '0.000000000'];
        $days[] = ['date' => $day->toDateString(), ...$tokens, ...$dayUsage];
        $totalGenerations += $dayUsage['generations'];
        $totalNanodollars += Money::fromDecimal($dayUsage['cost_usd'])->nanodollars;
    }

    Http::fake(["pixelforge.promptedit.dev/v1/usage?start_date={$startDate}&end_date={$endDate}" => Http::response([
        'object' => 'usage',
        'start_date' => $startDate,
        'end_date' => $endDate,
        'data' => $days,
        'total' => [
            'generations' => $totalGenerations,
            ...$tokens,
            'cost_usd' => Money::fromNanodollars($totalNanodollars)->toDecimal(),
        ],
    ])]);
}

/**
 * A generation that succeeded at the given time, with what Pixelforge charged us and what we charged the user.
 */
function succeededGeneration(User $user, string $completedAt, string $providerCost, string $charge): Generation
{
    return Generation::factory()->succeeded()->for($user)->create([
        'provider_cost' => Money::fromDecimal($providerCost),
        'charge' => Money::fromDecimal($charge),
        'created_at' => CarbonImmutable::parse($completedAt)->subSeconds(20),
        'completed_at' => $completedAt,
    ]);
}

function adminReportUrl(string $startDate, string $endDate): string
{
    return route('admin.report', ['start_date' => $startDate, 'end_date' => $endDate]);
}

beforeEach(fn () => $this->travelTo('2026-11-03 12:00:00'));

describe('access', function () {
    it('redirects guests to the login page', function () {
        $this->get(route('admin.report'))->assertRedirect(route('login'));
    });

    it('forbids users who are not admins', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.report'))
            ->assertForbidden();

        Http::assertNothingSent();
    });
});

describe('date range', function () {
    it('covers the last 30 days ending today when no range is chosen', function () {
        fakePixelforgeUsage('2026-10-05', '2026-11-03');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.report'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Report')
                ->where('report.start_date', '2026-10-05')
                ->where('report.end_date', '2026-11-03')
                ->has('report.days', 30)
                ->where('report.days.0.date', '2026-11-03')
                ->where('report.days.29.date', '2026-10-05'));
    });

    it('accepts a range of 92 days, the most Pixelforge reports', function () {
        fakePixelforgeUsage('2026-08-04', '2026-11-03');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-08-04', '2026-11-03'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('report.days', 92));
    });

    it('rejects an invalid range', function (array $query, string $field, string $message) {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.report', $query))
            ->assertSessionHasErrors([$field => $message]);

        Http::assertNothingSent();
    })->with([
        'more than 92 days' => [['start_date' => '2026-08-03', 'end_date' => '2026-11-03'], 'end_date', 'The date range can cover at most 92 days.'],
        'an end before the start' => [['start_date' => '2026-11-02', 'end_date' => '2026-11-01'], 'end_date', 'The end date field must be a date after or equal to start date.'],
        'an end after today' => [['start_date' => '2026-11-01', 'end_date' => '2026-11-04'], 'end_date', 'The end date field must be a date before or equal to today.'],
        'a date in another format' => [['start_date' => '01/11/2026', 'end_date' => '2026-11-02'], 'start_date', 'The start date field must match the format Y-m-d.'],
        'a start without an end' => [['start_date' => '2026-11-01'], 'end_date', 'The end date field is required when start date is present.'],
    ]);
});

describe('figures', function () {
    it('totals credit spend, provider cost and profit for each day and each user', function () {
        $ada = User::factory()->create(['name' => 'Ada']);
        $grace = User::factory()->create(['name' => 'Grace']);
        succeededGeneration($ada, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($ada, '2026-11-01 10:00:00', '0.305510000', '0.381887500');
        succeededGeneration($grace, '2026-11-01 11:00:00', '0.010000000', '0.012500000');
        succeededGeneration($grace, '2026-11-02 08:00:00', '0.020000000', '0.025000000');
        fakePixelforgeUsage('2026-11-01', '2026-11-02');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals', [
                    'succeeded' => 4,
                    'failed' => 0,
                    'credit_spend' => '0.490087500',
                    'provider_cost' => '0.392070000',
                    'profit' => '0.098017500',
                    'margin_percent' => '20.0',
                ])
                ->where('report.days.0.date', '2026-11-02')
                ->where('report.days.0.totals.credit_spend', '0.025000000')
                ->where('report.days.1.date', '2026-11-01')
                ->where('report.days.1.totals', [
                    'succeeded' => 3,
                    'failed' => 0,
                    'credit_spend' => '0.465087500',
                    'provider_cost' => '0.372070000',
                    'profit' => '0.093017500',
                    'margin_percent' => '20.0',
                ])
                ->has('report.days.1.users', 2)
                ->where('report.days.1.users.0.name', 'Ada')
                ->where('report.days.1.users.0.totals.credit_spend', '0.452587500')
                ->where('report.days.1.users.0.totals.provider_cost', '0.362070000')
                ->where('report.days.1.users.0.totals.profit', '0.090517500')
                ->where('report.days.1.users.1.name', 'Grace')
                ->where('report.days.1.users.1.totals.profit', '0.002500000')
                ->has('report.users', 2)
                ->where('report.users.0.name', 'Ada')
                ->where('report.users.0.totals.succeeded', 2)
                ->where('report.users.1.name', 'Grace')
                ->where('report.users.1.totals', [
                    'succeeded' => 2,
                    'failed' => 0,
                    'credit_spend' => '0.037500000',
                    'provider_cost' => '0.030000000',
                    'profit' => '0.007500000',
                    'margin_percent' => '20.0',
                ]));
    });

    it('counts a generation on the UTC day it completed, not the day it was created', function () {
        $user = User::factory()->create();
        Generation::factory()->succeeded()->for($user)->create([
            'created_at' => '2026-11-01 23:59:50',
            'completed_at' => '2026-11-02 00:00:05',
        ]);
        succeededGeneration($user, '2026-10-31 23:59:59', '0.010000000', '0.012500000');
        succeededGeneration($user, '2026-11-03 00:00:00', '0.010000000', '0.012500000');
        fakePixelforgeUsage('2026-11-01', '2026-11-02');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.days.0.date', '2026-11-02')
                ->where('report.days.0.totals.succeeded', 1)
                ->where('report.days.0.totals.provider_cost', '0.056560000')
                ->where('report.days.1.date', '2026-11-01')
                ->where('report.days.1.totals.succeeded', 0)
                ->where('report.days.1.users', [])
                ->where('report.totals.succeeded', 1));
    });

    it('leaves out unfinished generations and counts failed ones without any money', function () {
        $user = User::factory()->create();
        Generation::factory()->failed()->for($user)->create(['completed_at' => '2026-11-01 09:00:00']);
        Generation::factory()->processing()->for($user)->create(['created_at' => '2026-11-01 09:00:00']);
        Generation::factory()->for($user)->create(['created_at' => '2026-11-01 09:00:00']);
        fakePixelforgeUsage('2026-11-01', '2026-11-01');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals', [
                    'succeeded' => 0,
                    'failed' => 1,
                    'credit_spend' => '0.000000000',
                    'provider_cost' => '0.000000000',
                    'profit' => '0.000000000',
                    'margin_percent' => null,
                ])
                ->has('report.days.0.users', 1));
    });

    it('keeps the generations of deleted users, together in one row', function () {
        $ada = User::factory()->create(['name' => 'Ada']);
        $first = User::factory()->create();
        $second = User::factory()->create();
        succeededGeneration($ada, '2026-11-01 09:00:00', '0.010000000', '0.012500000');
        succeededGeneration($first, '2026-11-01 10:00:00', '0.056560000', '0.070700000');
        succeededGeneration($second, '2026-11-01 11:00:00', '0.020000000', '0.025000000');
        $first->delete();
        $second->delete();
        fakePixelforgeUsage('2026-11-01', '2026-11-01');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals.provider_cost', '0.086560000')
                ->has('report.users', 2)
                ->where('report.users.0.user_id', null)
                ->where('report.users.0.name', null)
                ->where('report.users.0.totals.succeeded', 2)
                ->where('report.users.0.totals.credit_spend', '0.095700000')
                ->where('report.users.0.totals.provider_cost', '0.076560000')
                ->where('report.users.1.name', 'Ada'));
    });
});

describe('reconciliation with Pixelforge', function () {
    it('matches each day and the total when our records agree with Pixelforge\'s usage', function () {
        $user = User::factory()->create();
        succeededGeneration($user, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($user, '2026-11-01 10:00:00', '0.305510000', '0.381887500');
        Generation::factory()->failed()->for($user)->create(['completed_at' => '2026-11-01 11:00:00']);
        fakePixelforgeUsage('2026-11-01', '2026-11-02', [
            '2026-11-01' => ['generations' => 2, 'cost_usd' => '0.362070000'],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.pixelforge_available', true)
                ->where('report.pixelforge', ['generations' => 2, 'total_tokens' => 0, 'cost' => '0.362070000'])
                ->where('report.reconciliation', ['matches' => true, 'cost_difference' => '0.000000000', 'generations_difference' => 0])
                ->where('report.days.0.reconciliation.matches', true)
                ->where('report.days.1.pixelforge.cost', '0.362070000')
                ->where('report.days.1.reconciliation', ['matches' => true, 'cost_difference' => '0.000000000', 'generations_difference' => 0]));
    });

    it('shows the difference on each day where our records disagree with Pixelforge\'s usage', function () {
        $user = User::factory()->create();
        succeededGeneration($user, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($user, '2026-11-02 09:00:00', '0.305510000', '0.381887500');
        fakePixelforgeUsage('2026-11-01', '2026-11-02', [
            '2026-11-01' => ['generations' => 2, 'cost_usd' => '0.112000000'],
            '2026-11-02' => ['generations' => 1, 'cost_usd' => '0.305510000'],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.reconciliation', ['matches' => false, 'cost_difference' => '-0.055440000', 'generations_difference' => -1])
                ->where('report.days.0.reconciliation.matches', true)
                ->where('report.days.1.reconciliation', ['matches' => false, 'cost_difference' => '-0.055440000', 'generations_difference' => -1]));
    });

    it('still shows our own figures when Pixelforge\'s usage cannot be loaded', function () {
        succeededGeneration(User::factory()->create(), '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        Http::fake(['pixelforge.promptedit.dev/v1/usage?start_date=2026-11-01&end_date=2026-11-01' => Http::response(status: 503)]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.pixelforge_available', false)
                ->where('report.pixelforge', null)
                ->where('report.reconciliation', null)
                ->where('report.totals.provider_cost', '0.056560000')
                ->where('report.days.0.pixelforge', null)
                ->where('report.days.0.reconciliation', null));
    });
});
