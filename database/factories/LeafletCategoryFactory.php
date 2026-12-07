<?php

namespace Database\Factories;

use App\Models\LeafletCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LeafletCategory>
 */
class LeafletCategoryFactory extends Factory
{
    protected $model = LeafletCategory::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true)).' Notices';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
