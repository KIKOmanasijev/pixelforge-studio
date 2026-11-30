<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

it('returns the most a generation can cost the user, including the markup', function (array $input, string $expected) {
    fakePixelforgePricing();

    $this->actingAs(User::factory()->create())
        ->postJson(route('generations.estimate'), $input)
        ->assertOk()
        ->assertExactJson(['estimated_charge' => $expected]);
})->with([
    // The docs' worst case ($0.373875) plus 25%.
    'high landscape with two references' => [[
        'prompt' => str_repeat('a', 400),
        'size' => '1536x1024',
        'quality' => 'high',
        'reference_images' => ['https://example.com/a.png', 'https://example.com/b.png'],
    ], '0.467343750'],
    // Characters, not bytes, are counted: 400 two-byte characters estimate the same as 400 ASCII ones.
    'a multibyte prompt' => [[
        'prompt' => str_repeat('é', 400),
        'size' => '1536x1024',
        'quality' => 'high',
        'reference_images' => ['https://example.com/a.png', 'https://example.com/b.png'],
    ], '0.467343750'],
    // 4,300 output and 8,000 reasoning tokens, no text yet.
    'an empty prompt' => [['prompt' => '', 'size' => '1024x1024', 'quality' => 'high'], '0.340000000'],
]);

it('returns 422 for an unknown size', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('generations.estimate'), ['size' => '512x512', 'quality' => 'high'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('size');
});

it('returns 503 when Pixelforge pricing is unavailable', function () {
    Http::fake(['pixelforge.promptedit.dev/v1/pricing' => Http::response(status: 503)]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('generations.estimate'), ['size' => '1024x1024', 'quality' => 'high'])
        ->assertServiceUnavailable()
        ->assertJson(['message' => 'Pixelforge is unavailable right now. Please try again in a moment.']);
});
