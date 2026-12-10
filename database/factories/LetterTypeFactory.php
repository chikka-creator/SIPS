<?php

namespace Database\Factories;

use App\Models\LetterType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LetterType>
 */
class LetterTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'code' => Str::upper(Str::random(3)).fake()->unique()->numberBetween(10, 99),
            'template_view' => null,
            'form_schema' => null,
            'is_active' => true,
            'requires_principal' => false,
        ];
    }
}
