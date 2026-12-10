<?php

namespace Database\Factories;

use App\Enums\OrganizationType;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'name' => Str::title($name),
            'type' => OrganizationType::Ekskul,
            'code' => Str::upper(Str::random(3)).fake()->unique()->numberBetween(10, 99),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function osis(array $attributes = []): static
    {
        return $this->state(fn (array $attrs) => array_merge([
            'name' => 'OSIS',
            'type' => OrganizationType::Osis,
            'code' => 'OSIS'.fake()->unique()->numberBetween(100, 999),
        ], $attributes));
    }

    public function ekskul(array $attributes = []): static
    {
        return $this->state(fn (array $attrs) => array_merge([
            'type' => OrganizationType::Ekskul,
        ], $attributes));
    }
}
