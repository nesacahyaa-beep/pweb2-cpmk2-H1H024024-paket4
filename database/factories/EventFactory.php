<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->randomElement(['Workshop', 'Seminar', 'Pelatihan', 'Kompetisi', 'Webinar', 'Gathering'])
                . ' ' . fake()->randomElement(['Robotika', 'IoT', 'Web Development', 'Desain Grafis', 'Kewirausahaan', 'Fotografi', 'Public Speaking', 'Basis Data']),
            'deskripsi' => fake()->sentence(12),
            'tanggal' => fake()->dateTimeBetween('-1 month', '+3 months')->format('Y-m-d'),
            'lokasi' => fake()->randomElement(['Aula Fakultas Teknik', 'Lab Komputer 1', 'Ruang Seminar', 'GOR Unsoed', 'Zoom Meeting']),
            'kuota' => fake()->numberBetween(10, 40),
        ];
    }
}