<?php

use App\Actions\FailGeneration;
use App\Actions\UpdateGenerationFromPixelforge;
use App\Data\PixelforgeGenerationData;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The GET /v1/usage body Pixelforge returns for a range. Days left out had no usage, and
 * Pixelforge lists them with zeros.
 *
 * @param  array<string, array{generations: int, cost_usd: string}>  $usage  Keyed by date.
 * @return array<string, mixed>
 */
function pixelforgeUsage(string $startDate, string $endDate, array $usage = []): array
{
    $tokens = ['input_text_tokens' => 0, 'input_image_tokens' => 0, 'output_tokens' => 0, 'reasoning_tokens' => 0];
    $days = [];
    $totalGenerations = 0;
    $totalCost = Money::zero();

    for ($day = CarbonImmutable::parse($startDate); $day->lte(CarbonImmutable::parse($endDate)); $day = $day->addDay()) {
        $dayUsage = $usage[$day->toDateString()] ?? ['generations' => 0, 'cost_usd' => '0.000000000'];
        $days[] = ['date' => $day->toDateString(), ...$tokens, ...$dayUsage];
        $totalGenerations += $dayUsage['generations'];
        $totalCost = $totalCost->plus(Money::fromDecimal($dayUsage['cost_usd']));
    }

    return [
        'object' => 'usage',
        'start_date' => $startDate,
        'end_date' => $endDate,
        'data' => $days,
        'total' => ['generations' => $totalGenerations, ...$tokens, 'cost_usd' => $totalCost->toDecimal()],
    ];
}

/**
 * Fake GET /v1/usage for exactly this range.
 *
 * @param  array<string, array{generations: int, cost_usd: string}>  $usage  Keyed by date.
 */
function fakePixelforgeUsage(string $startDate, string $endDate, array $usage = []): void
{
    Http::fake(["pixelforge.promptedit.dev/v1/usage?start_date={$startDate}&end_date={$endDate}" => Http::response(pixelforgeUsage($startDate, $endDate, $usage))]);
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

/**
 * Open the report as an admin, load the deferred comparison with Pixelforge, and assert on it.
 *
 * @param  Closure(Assert): mixed  $assertions
 */
function assertReconciliation(string $startDate, string $endDate, Closure $assertions): void
{
    test()->actingAs(User::factory()->admin()->create())
        ->get(adminReportUrl($startDate, $endDate))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('reconciliation')
            ->loadDeferredProps($assertions));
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
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.report'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Report')
                ->where('report.start_date', '2026-10-05')
                ->where('report.end_date', '2026-11-03')
                ->where('report.today', '2026-11-03')
                ->has('report.days', 30)
                ->where('report.days.0.date', '2026-11-03')
                ->where('report.days.29.date', '2026-10-05'));
    });

    it('accepts a range of 92 days, the most Pixelforge reports', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-08-04', '2026-11-03'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('report.days', 92));
    });

    it('rejects an invalid range', function (array $query, string $field, string $message) {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.report', $query))
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'more than 92 days' => [['start_date' => '2026-08-03', 'end_date' => '2026-11-03'], 'end_date', 'The date range can cover at most 92 days.'],
        'an end before the start' => [['start_date' => '2026-11-02', 'end_date' => '2026-11-01'], 'end_date', 'The end date field must be a date after or equal to start date.'],
        'an end after today' => [['start_date' => '2026-11-01', 'end_date' => '2026-11-04'], 'end_date', 'The end date field must be a date before or equal to today.'],
        'a date in another format' => [['start_date' => '01/11/2026', 'end_date' => '2026-11-02'], 'start_date', 'The start date field must match the format Y-m-d.'],
        'a start without an end' => [['start_date' => '2026-11-01'], 'end_date', 'The end date field is required when start date is present.'],
    ]);
});

describe('our figures', function () {
    it('renders our figures without waiting for Pixelforge', function () {
        succeededGeneration(User::factory()->create(), '2026-11-01 09:00:00', '0.056560000', '0.070700000');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals.provider_cost', '0.056560000')
                ->missing('reconciliation'));

        Http::assertNothingSent();
    });

    it('totals credit spend, provider cost and profit for each day and each user', function () {
        $ada = User::factory()->create(['name' => 'Ada']);
        $grace = User::factory()->create(['name' => 'Grace']);
        succeededGeneration($ada, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($ada, '2026-11-01 10:00:00', '0.305510000', '0.381887500');
        succeededGeneration($grace, '2026-11-01 11:00:00', '0.010000000', '0.012500000');
        succeededGeneration($grace, '2026-11-02 08:00:00', '0.020000000', '0.025000000');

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

    it('shows a loss as a negative profit and margin', function () {
        succeededGeneration(User::factory()->create(), '2026-11-01 09:00:00', '0.305510000', '0.250000000');

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals.profit', '-0.055510000')
                ->where('report.totals.margin_percent', '-22.2')
                ->where('report.days.0.totals.profit', '-0.055510000')
                ->where('report.users.0.totals.profit', '-0.055510000'));
    });

    it('counts a generation on the UTC day it completed, not the day it was created', function () {
        $user = User::factory()->create();
        Generation::factory()->succeeded()->for($user)->create([
            'created_at' => '2026-11-01 23:59:50',
            'completed_at' => '2026-11-02 00:00:05',
        ]);
        succeededGeneration($user, '2026-10-31 23:59:59', '0.010000000', '0.012500000');
        succeededGeneration($user, '2026-11-03 00:00:00', '0.010000000', '0.012500000');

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

    it('counts the unfinished and gave-up generations of each day, which may not be settled yet', function () {
        $user = User::factory()->create();
        Generation::factory()->processing()->for($user)->create(['created_at' => '2026-11-01 09:00:00']);
        Generation::factory()->for($user)->create(['created_at' => '2026-11-01 23:59:59']);
        Generation::factory()->for($user)->create(['created_at' => '2026-11-02 00:00:00']);
        Generation::factory()->for($user)->create([
            'status' => 'failed',
            'provider_cost' => Money::zero(),
            'charge' => Money::zero(),
            'error_code' => Generation::SUBMISSION_FAILED,
            'created_at' => '2026-11-01 23:00:00',
            'completed_at' => '2026-11-02 00:10:00',
        ]);
        Generation::factory()->failed()->for($user)->create(['completed_at' => '2026-11-02 01:00:00']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.days.0.date', '2026-11-02')
                ->where('report.days.0.unfinished', 1)
                ->where('report.days.0.gave_up', 1)
                ->where('report.days.1.unfinished', 2)
                ->where('report.days.1.gave_up', 0));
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
    it('matches each day and the total when our provider costs equal Pixelforge\'s usage', function () {
        $user = User::factory()->create();
        succeededGeneration($user, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($user, '2026-11-01 10:00:00', '0.305510000', '0.381887500');
        Generation::factory()->failed()->for($user)->create(['completed_at' => '2026-11-02 11:00:00']);
        fakePixelforgeUsage('2026-11-01', '2026-11-02', [
            '2026-11-01' => ['generations' => 2, 'cost_usd' => '0.362070000'],
        ]);

        assertReconciliation('2026-11-01', '2026-11-02', fn (Assert $reload) => $reload
            ->where('reconciliation.failure', null)
            ->where('reconciliation.total', [
                'billed' => ['generations' => 2, 'cost' => '0.362070000'],
                'matches' => true,
                'cost_difference' => '0.000000000',
                'generations_difference' => 0,
                'profit' => '0.090517500',
            ])
            ->where('reconciliation.days.2026-11-01.matches', true)
            ->where('reconciliation.days.2026-11-02.billed', ['generations' => 0, 'cost' => '0.000000000'])
            ->where('reconciliation.days.2026-11-02.matches', true));
    });

    it('flags a day where Pixelforge billed a different cost, with the profit by Pixelforge\'s bill', function () {
        $user = User::factory()->create();
        succeededGeneration($user, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        succeededGeneration($user, '2026-11-02 09:00:00', '0.305510000', '0.381887500');
        fakePixelforgeUsage('2026-11-01', '2026-11-02', [
            '2026-11-01' => ['generations' => 1, 'cost_usd' => '0.112000000'],
            '2026-11-02' => ['generations' => 1, 'cost_usd' => '0.305510000'],
        ]);

        assertReconciliation('2026-11-01', '2026-11-02', fn (Assert $reload) => $reload
            ->where('reconciliation.total.matches', false)
            ->where('reconciliation.total.cost_difference', '0.055440000')
            ->where('reconciliation.days.2026-11-02.matches', true)
            ->where('reconciliation.days.2026-11-01', [
                'billed' => ['generations' => 1, 'cost' => '0.112000000'],
                'matches' => false,
                'cost_difference' => '0.055440000',
                'generations_difference' => 0,
                'profit' => '-0.041300000',
            ]));
    });

    it('flags a day where Pixelforge billed generations we have no record of', function () {
        fakePixelforgeUsage('2026-11-01', '2026-11-01', [
            '2026-11-01' => ['generations' => 1, 'cost_usd' => '0.305510000'],
        ]);

        assertReconciliation('2026-11-01', '2026-11-01', fn (Assert $reload) => $reload
            ->where('reconciliation.days.2026-11-01.matches', false)
            ->where('reconciliation.days.2026-11-01.cost_difference', '0.305510000')
            ->where('reconciliation.days.2026-11-01.generations_difference', 1));
    });

    it('only hints at a different generation count when the costs match', function () {
        $user = User::factory()->create();
        succeededGeneration($user, '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        Generation::factory()->failed()->for($user)->create(['completed_at' => '2026-11-01 10:00:00']);
        fakePixelforgeUsage('2026-11-01', '2026-11-01', [
            '2026-11-01' => ['generations' => 2, 'cost_usd' => '0.056560000'],
        ]);

        assertReconciliation('2026-11-01', '2026-11-01', fn (Assert $reload) => $reload
            ->where('reconciliation.days.2026-11-01.matches', true)
            ->where('reconciliation.days.2026-11-01.generations_difference', 1));
    });

    it('treats a day missing from Pixelforge\'s usage as no usage', function () {
        succeededGeneration(User::factory()->create(), '2026-11-02 09:00:00', '0.056560000', '0.070700000');
        $usage = pixelforgeUsage('2026-11-01', '2026-11-02');
        $usage['data'] = [$usage['data'][0]];
        Http::fake(['pixelforge.promptedit.dev/v1/usage?start_date=2026-11-01&end_date=2026-11-02' => Http::response($usage)]);

        assertReconciliation('2026-11-01', '2026-11-02', fn (Assert $reload) => $reload
            ->where('reconciliation.days.2026-11-02.billed', ['generations' => 0, 'cost' => '0.000000000'])
            ->where('reconciliation.days.2026-11-02.matches', false)
            ->where('reconciliation.days.2026-11-02.cost_difference', '-0.056560000'));
    });

    it('counts a generation we gave up submitting once, on the day Pixelforge completed it, when it succeeded after all', function () {
        $this->travelTo('2026-11-01 23:59:00');
        $generation = Generation::factory()->create();
        app(FailGeneration::class)->handle($generation, Generation::SUBMISSION_FAILED, 'Pixelforge could not be reached.');
        app(UpdateGenerationFromPixelforge::class)->handle($generation, PixelforgeGenerationData::fromArray(pixelforgeGeneration($generation, [
            'completed_at' => '2026-11-02T00:00:05Z',
        ])));
        $this->travelTo('2026-11-03 12:00:00');
        fakePixelforgeUsage('2026-11-01', '2026-11-02', [
            '2026-11-02' => ['generations' => 1, 'cost_usd' => '0.305510000'],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-02'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals.succeeded', 1)
                ->where('report.totals.failed', 0)
                ->where('report.days.0.totals.provider_cost', '0.305510000')
                ->where('report.days.1.gave_up', 0)
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('reconciliation.total.matches', true)));
    });

    it('asks Pixelforge for each range at most once a minute', function () {
        fakePixelforgeUsage('2026-11-01', '2026-11-01');
        $admin = User::factory()->admin()->create();

        foreach (range(1, 2) as $visit) {
            $this->actingAs($admin)
                ->get(adminReportUrl('2026-11-01', '2026-11-01'))
                ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('reconciliation.failure', null)));
        }

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://pixelforge.promptedit.dev/v1/usage?start_date=2026-11-01&end_date=2026-11-01');
    });

    it('still shows our own figures, and why, when Pixelforge\'s usage cannot be loaded', function (Closure $response, string $failure) {
        succeededGeneration(User::factory()->create(), '2026-11-01 09:00:00', '0.056560000', '0.070700000');
        Http::fake(['pixelforge.promptedit.dev/v1/usage?start_date=2026-11-01&end_date=2026-11-01' => $response]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(adminReportUrl('2026-11-01', '2026-11-01'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.totals.provider_cost', '0.056560000')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('reconciliation', ['failure' => $failure, 'total' => null, 'days' => []])));
    })->with([
        'an outage' => [fn () => Http::response(status: 503), 'unavailable'],
        'a connection failure' => [fn () => Http::failedConnection(), 'unavailable'],
        'a revoked API key' => [fn () => Http::response(['error' => ['type' => 'authentication_error', 'code' => 'invalid_api_key', 'message' => 'Invalid API key.']], 401), 'invalid_api_key'],
        'the rate limit' => [fn () => Http::response(['error' => ['type' => 'rate_limit_error', 'code' => 'rate_limit_exceeded', 'message' => 'Too many requests.']], 429, ['Retry-After' => '30']), 'rate_limited'],
        'a body without the documented shape' => [fn () => Http::response(['object' => 'usage', 'data' => [['date' => '2026-11-01', 'generations' => '1', 'cost_usd' => 0.5]]]), 'invalid_response'],
        'a body that is not JSON' => [fn () => Http::response('<html>Bad gateway</html>'), 'invalid_response'],
    ]);
});
