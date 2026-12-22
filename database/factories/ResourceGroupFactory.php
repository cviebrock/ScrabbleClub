<?php

namespace Database\Factories;

use App\Models\ResourceGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResourceGroup>
 */
class ResourceGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->unique()->words(2, true),
            'sort_order' => fake()->unique()->numberBetween(1, 1000),
            'is_private' => false,
        ];
    }

    public function private(): static
    {
        return $this->state(fn (): array => ['is_private' => true]);
    }
}
