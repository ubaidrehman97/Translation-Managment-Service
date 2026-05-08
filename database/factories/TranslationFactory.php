<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'locale' => fake()->randomElement(['en', 'fr', 'es']),
            'key' => 'key.'.fake()->unique()->numberBetween(1, 1_000_000),
            'content' => fake()->sentence(),
        ];
    }
}
