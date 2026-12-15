<?php

declare(strict_types=1);

namespace Modules\Clinics\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Clinics\Models\Clinic;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => fake()->numberBetween(1, 100000),
            'name' => fake()->company(),
            'settings' => [],
        ];
    }
}
