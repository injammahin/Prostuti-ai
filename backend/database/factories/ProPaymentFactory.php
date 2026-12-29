<?php

namespace Database\Factories;

use App\Models\ProPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProPayment>
 */
class ProPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'trx_id' => strtoupper(fake()->unique()->bothify('??#?##?###')),
            'sender' => '017'.fake()->numerify('########'),
            'status' => 'pending',
            'days' => 30,
        ];
    }
}
