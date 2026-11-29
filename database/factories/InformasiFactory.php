<?php

namespace Database\Factories;

use App\Enums\Kategori;
use App\Enums\StatusKonten;
use App\Models\Informasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Informasi>
 */
class InformasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = fake()->unique()->sentence(4);

        return [
            'judul' => ['id' => $judul, 'en' => null],
            'kategori' => Kategori::Berita,
            'tanggal' => fake()->dateTimeBetween('-1 month'),
            'ringkasan' => ['id' => fake()->sentence(12)],
            'isi' => ['id' => '<p>'.fake()->paragraph().'</p>'],
            'status' => StatusKonten::Published,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => StatusKonten::Draft]);
    }

    public function kategori(Kategori $kategori): static
    {
        return $this->state(['kategori' => $kategori]);
    }
}
