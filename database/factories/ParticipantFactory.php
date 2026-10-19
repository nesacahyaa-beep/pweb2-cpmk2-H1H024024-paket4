<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nim' => $this->faker->unique()->numerify('H1H0#####'),
            'nama' => fake('id_ID')->name(),
            'prodi' => fake()->randomElement(['Teknik Komputer', 'Teknik Elektro', 'Teknik Sipil', 'Teknik Industri', 'Informatika']),
            'email' => $this->faker->unique()->safeEmail(),
        ];
    }
}