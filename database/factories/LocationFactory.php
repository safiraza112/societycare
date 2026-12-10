<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Location> — test-suite only. */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'name' => 'Block '.fake()->unique()->bothify('??##'),
            'type' => 'block',
            'is_active' => true,
        ];
    }
}
