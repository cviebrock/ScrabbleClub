<?php

namespace Database\Factories;

use App\Models\Resource;
use App\Models\ResourceGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Resource>
 */
class ResourceFactory extends Factory
{
    /**
     * A link resource by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resource_group_id' => ResourceGroup::factory(),
            'title'             => rtrim(fake()->sentence(3), '.'),
            'description'       => fake()->sentence(),
            'url'               => fake()->url(),
            'sort_order'        => fake()->numberBetween(1, 1000),
            'is_active'         => true,
        ];
    }

    public function link(): static
    {
        return $this->state(fn (): array => ['url' => fake()->url()]);
    }

    /**
     * An uploaded file, in the `file://<token>/<name>` form. The file itself is not created.
     */
    public function file(string $name = 'document.pdf'): static
    {
        return $this->state(fn (): array => ['url' => 'file://' . Str::random(16) . '/' . $name]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
