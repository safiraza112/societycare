<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> — test-suite only. */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'name' => 'Category '.fake()->unique()->bothify('??##'),
            'icon' => 'bi-tag',
            'default_priority' => 'medium',
            'sla_hours' => 48,
            'is_active' => true,
        ];
    }
}
