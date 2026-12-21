<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DestinationImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Destination::all() as $destination) {
            $destination->images()->delete();

            for ($i = 1; $i <= 3; $i++) {
                $localPath = "destinations/{$destination->slug}-{$i}.jpg";

                // Pakai foto lokal kalau ada, kalau tidak pakai gambar contoh
                $path = Storage::disk('public')->exists($localPath)
                    ? $localPath
                    : "https://picsum.photos/seed/{$destination->slug}-{$i}/900/600";

                $destination->images()->create([
                    'path' => $path,
                    'sort_order' => $i,
                ]);
            }
        }
    }
}
