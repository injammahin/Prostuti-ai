<?php

namespace Database\Factories;

use App\Models\CurrentAffair;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurrentAffair>
 */
class CurrentAffairFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(4),
            'week_start' => CurrentAffair::weekOf(now())->toDateString(),
            'scope' => fake()->randomElement(array_keys(CurrentAffair::SCOPES)),
            'topic' => 'অর্থনীতি',
            'question' => fake()->sentence().'?',
            'answer' => fake()->words(2, true),
            'detail' => fake()->paragraph(),
            'question_en' => fake()->sentence().'?',
            'answer_en' => fake()->words(2, true),
            'event_date' => now()->toDateString(),
            'source_name' => 'Example',
            'source_url' => fake()->url(),
            'position' => 0,
            'is_published' => true,
        ];
    }
}
