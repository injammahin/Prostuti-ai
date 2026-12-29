<?php

namespace Database\Factories;

use App\Models\ProEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProEvent>
 */
class ProEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_id' => fake()->uuid(),
            'event' => fake()->randomElement(array_keys(ProEvent::LABELS)),
            'path' => '/app/pro',
            'device' => 'mobile',
        ];
    }
}
