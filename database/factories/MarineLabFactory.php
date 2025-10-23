<?php

namespace Database\Factories;

use App\Models\MarineLab;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarineLab>
 */
class MarineLabFactory extends Factory
{
    protected $model = MarineLab::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company . ' Marine Lab',
            'alias' => $this->faker->unique()->slug(2),
            'ocean_basin' => $this->faker->randomElement(['Atlantic', 'Pacific', 'Indian', 'Southern', 'Arctic']),
            'metadata' => [
                'founded' => $this->faker->year(),
                'contact' => $this->faker->email(),
            ],
        ];
    }
}
