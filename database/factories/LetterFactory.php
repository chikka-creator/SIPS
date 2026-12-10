<?php

namespace Database\Factories;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Letter>
 */
class LetterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'letter_type_id' => LetterType::factory(),
            'created_by' => User::factory(),
            'mode' => LetterMode::Form,
            'title' => fake()->sentence(4),
            'content' => [
                'description' => fake()->paragraph(),
                'location' => fake()->city(),
                'person_in_charge' => fake()->name(),
            ],
            'file_path' => null,
            'activity_date_start' => now()->toDateString(),
            'activity_date_end' => now()->addDay()->toDateString(),
            'location' => fake()->city(),
            'status' => LetterStatus::Draft,
            'current_step' => null,
            'letter_number' => null,
            'approved_at' => null,
            'approved_by' => null,
            'printed_at' => null,
            'submitted_at' => null,
        ];
    }

    public function withStatus(LetterStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
