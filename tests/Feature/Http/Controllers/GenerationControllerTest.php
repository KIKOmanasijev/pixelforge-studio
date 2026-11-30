<?php

use App\Enums\GenerationStatus;
use App\Jobs\SubmitGeneration;
use App\Models\CreditPurchase;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

describe('index', function () {
    it('redirects guests to the login page', function () {
        $this->get(route('generations.index'))->assertRedirect(route('login'));
    });

    it('shows only the user\'s own generations', function () {
        $user = User::factory()->create();
        $generation = Generation::factory()->succeeded()->for($user)->create();
        Generation::factory()->create();

        $this->actingAs($user)
            ->get(route('generations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('generations/Index')
                ->has('generations.data', 1)
                ->where('generations.data.0.id', $generation->id)
                ->where('generations.data.0.charge', '0.070700000'));
    });
});

describe('store', function () {
    it('records the generation with its estimate and submits it in the background', function () {
        Queue::fake([SubmitGeneration::class]);
        fakePixelforgePricing();
        $user = User::factory()->has(CreditPurchase::factory())->create();

        $this->actingAs($user)
            ->post(route('generations.store'), [
                'prompt' => str_repeat('a', 400),
                'size' => '1536x1024',
                'quality' => 'high',
                'reference_images' => ['https://example.com/a.png', 'https://example.com/b.png'],
            ])
            ->assertRedirect(route('generations.index'));

        $generation = Generation::sole();

        expect($generation->user_id)->toBe($user->id)
            ->and($generation->status)->toBe(GenerationStatus::Queued)
            ->and($generation->estimated_charge->toDecimal())->toBe('0.467343750')
            ->and($generation->reference_images)->toBe(['https://example.com/a.png', 'https://example.com/b.png']);

        Queue::assertPushed(SubmitGeneration::class, fn (SubmitGeneration $job) => $job->generation->is($generation));
    });

    it('creates the generation when the balance exactly covers its estimate', function () {
        Queue::fake([SubmitGeneration::class]);
        fakePixelforgePricing();
        $user = User::factory()->has(CreditPurchase::factory()->state(['amount' => Money::fromDecimal('0.086275')]))->create();

        $this->actingAs($user)
            ->post(route('generations.store'), ['prompt' => 'A lighthouse', 'size' => '1024x1024', 'quality' => 'medium'])
            ->assertRedirect(route('generations.index'))
            ->assertSessionHasNoErrors();

        expect(Generation::sole()->estimated_charge->toDecimal())->toBe('0.086275000');
        Queue::assertPushed(SubmitGeneration::class);
    });

    it('blocks the generation when the balance does not cover its estimate', function (Closure $createUser, string $message) {
        Queue::fake([SubmitGeneration::class]);
        fakePixelforgePricing();
        $user = $createUser();
        $existingGenerations = Generation::count();

        $this->actingAs($user)
            ->from(route('generations.index'))
            ->post(route('generations.store'), ['prompt' => 'A lighthouse', 'size' => '1024x1024', 'quality' => 'medium'])
            ->assertRedirect(route('generations.index'))
            ->assertSessionHasErrors(['credits' => $message]);

        expect(Generation::count())->toBe($existingGenerations);
        Queue::assertNotPushed(SubmitGeneration::class);
    })->with([
        'no credits' => [
            fn () => User::factory()->create(),
            'Not enough credits: this image can cost up to $0.086275, and you have $0.00 available.',
        ],
        'one nanodollar short' => [
            fn () => User::factory()->has(CreditPurchase::factory()->state(['amount' => Money::fromNanodollars(86_274_999)]))->create(),
            'Not enough credits: this image can cost up to $0.086275, and you have $0.086274999 available.',
        ],
        'credits held by an unfinished generation' => [
            fn () => User::factory()
                ->has(CreditPurchase::factory()->state(['amount' => Money::fromDecimal('0.1')]))
                ->has(Generation::factory()->processing()->state(['estimated_charge' => Money::fromDecimal('0.05')]))
                ->create(),
            'Not enough credits: this image can cost up to $0.086275, and you have $0.05 available.',
        ],
        'a balance below zero' => [
            fn () => User::factory()->has(Generation::factory()->succeeded())->create(),
            'Not enough credits: this image can cost up to $0.086275, and you have -$0.0707 available.',
        ],
    ]);

    it('unblocks generating once a purchase brings a negative balance back above the estimate', function () {
        Queue::fake([SubmitGeneration::class]);
        fakePixelforgePricing();
        $user = User::factory()->has(Generation::factory()->succeeded())->create();
        $input = ['prompt' => 'A lighthouse', 'size' => '1024x1024', 'quality' => 'medium'];

        $this->actingAs($user)
            ->post(route('generations.store'), $input)
            ->assertSessionHasErrors('credits');

        $this->post(route('credit-purchases.store'), ['pack' => 5]);

        $this->post(route('generations.store'), $input)->assertSessionHasNoErrors();

        expect($user->generations()->count())->toBe(2);
        Queue::assertPushed(SubmitGeneration::class);
    });

    it('keeps the user on the page with an error when Pixelforge pricing is unavailable', function () {
        Queue::fake([SubmitGeneration::class]);
        Http::fake(['pixelforge.promptedit.dev/v1/pricing' => Http::response(status: 503)]);

        $this->actingAs(User::factory()->create())
            ->from(route('generations.index'))
            ->post(route('generations.store'), ['prompt' => 'A lighthouse', 'size' => '1024x1024', 'quality' => 'medium'])
            ->assertRedirect(route('generations.index'))
            ->assertSessionHasErrors(['generation' => 'Pixelforge is unavailable right now. Please try again in a moment.']);

        expect(Generation::count())->toBe(0);
        Queue::assertNotPushed(SubmitGeneration::class);
    });

    it('rejects invalid input', function (array $input, string $field) {
        Queue::fake([SubmitGeneration::class]);

        $this->actingAs(User::factory()->create())
            ->post(route('generations.store'), [
                'prompt' => 'A lighthouse',
                'size' => '1024x1024',
                'quality' => 'medium',
                ...$input,
            ])
            ->assertSessionHasErrors($field);

        expect(Generation::count())->toBe(0);
        Queue::assertNotPushed(SubmitGeneration::class);
    })->with([
        'a missing prompt' => [['prompt' => ''], 'prompt'],
        'a prompt over 4,000 characters' => [['prompt' => str_repeat('a', 4001)], 'prompt'],
        'an unknown size' => [['size' => '512x512'], 'size'],
        'an unknown quality' => [['quality' => 'ultra'], 'quality'],
        'more than four reference images' => [['reference_images' => array_fill(0, 5, 'https://example.com/a.png')], 'reference_images'],
        'a reference image that is not a URL' => [['reference_images' => ['not-a-url']], 'reference_images.0'],
        'a non-http reference image' => [['reference_images' => ['ftp://example.com/a.png']], 'reference_images.0'],
    ]);
});
