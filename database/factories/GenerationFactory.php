<?php

namespace Database\Factories;

use App\Enums\GenerationStatus;
use App\Enums\ImageQuality;
use App\Enums\ImageSize;
use App\Models\Generation;
use App\Models\User;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Generation>
 */
class GenerationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => GenerationStatus::Queued,
            'prompt' => fake()->sentence(),
            'size' => ImageSize::Square,
            'quality' => ImageQuality::Medium,
            'reference_images' => [],
            'estimated_charge' => Money::fromNanodollars(101_515_625),
        ];
    }

    /**
     * Indicate that Pixelforge accepted the generation.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'pixelforge_id' => 'gen_'.fake()->unique()->regexify('[A-Z0-9]{26}'),
        ]);
    }

    /**
     * Indicate that the generation is being processed.
     */
    public function processing(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => GenerationStatus::Processing,
            'started_at' => now(),
        ]);
    }

    /**
     * Indicate that the generation succeeded: 12 text, 1,100 output and 1,000 reasoning tokens.
     */
    public function succeeded(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => GenerationStatus::Succeeded,
            'rates' => [
                'input_text_tokens' => '5.00',
                'input_image_tokens' => '10.00',
                'output_tokens' => '40.00',
                'reasoning_tokens' => '12.50',
            ],
            'usage' => [
                'input_text_tokens' => 12,
                'input_image_tokens' => 0,
                'output_tokens' => 1100,
                'reasoning_tokens' => 1000,
                'total_tokens' => 2112,
            ],
            'provider_cost' => Money::fromNanodollars(56_560_000),
            'charge' => Money::fromNanodollars(70_700_000),
            'image_url' => 'https://pixelforge.promptedit.dev/images/example.png',
            'image_url_expires_at' => now()->addDay(),
            'started_at' => now(),
            'completed_at' => now(),
        ]);
    }

    /**
     * Indicate that the generation failed.
     */
    public function failed(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => GenerationStatus::Failed,
            'provider_cost' => Money::zero(),
            'charge' => Money::zero(),
            'error_code' => 'generation_failed',
            'error_message' => 'The model could not produce an image for this prompt.',
            'completed_at' => now(),
        ]);
    }
}
