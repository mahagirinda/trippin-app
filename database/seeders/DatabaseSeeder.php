<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Default Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@tripin.test'],
            [
                'name' => 'Administrator Tripin',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $user = User::firstOrCreate(
            ['email' => 'user@tripin.test'],
            [
                'name' => 'Wisatawan Santai',
                'password' => Hash::make('password'),
                'role' => 'user',
            ]
        );

        $traveler2 = User::firstOrCreate(
            ['email' => 'traveler@tripin.test'],
            [
                'name' => 'Risa Explorer',
                'password' => Hash::make('password'),
                'role' => 'user',
            ]
        );

        // 2. Create Initial Destinations
        $destinationsData = [
            [
                'name' => 'Pantai Kuta Bali',
                'category' => 'pantai',
                'description' => 'Pantai pasir putih legendaris di selatan Bali yang terkenal dengan pemandangan matahari terbenam (sunset) yang spektakuler, ombak ideal untuk berselancar pemula, dan deretan kafe pesisir pantai yang semarak.',
                'location_name' => 'Badung, Bali',
                'latitude' => -8.7185,
                'longitude' => 115.1686,
                'price_estimate' => 10000,
                'opening_hours' => '24 Jam',
            ],
            [
                'name' => 'Gunung Bromo',
                'category' => 'gunung',
                'description' => 'Gunung berapi aktif ikonik di Jawa Timur dengan kawah dramatis di tengah hamparan lautan pasir berbisik dan panorama matahari terbit memukau dari spot Penanjakan.',
                'location_name' => 'Probolinggo, Jawa Timur',
                'latitude' => -7.9425,
                'longitude' => 112.9530,
                'price_estimate' => 35000,
                'opening_hours' => '03.00 - 18.00 WIB',
            ],
            [
                'name' => 'Candi Borobudur',
                'category' => 'budaya',
                'description' => 'Candi Buddha terbesar di dunia peninggalan wangsa Syailendra abad ke-8 yang diakui sebagai Situs Warisan Dunia UNESCO, dihiasi relief naratif berharga dan stupa megah.',
                'location_name' => 'Magelang, Jawa Tengah',
                'latitude' => -7.6079,
                'longitude' => 110.2038,
                'price_estimate' => 50000,
                'opening_hours' => '06.30 - 16.30 WIB',
            ],
            [
                'name' => 'Kuliner Jalan Malioboro',
                'category' => 'kuliner',
                'description' => 'Pusat wisata kuliner dan belanja di jantung Yogyakarta, menghadirkan aneka kuliner khas seperti Gudeg Wijilan, Bakpia Pathok hangat, wedang ronde, serta pentas seniman jalanan.',
                'location_name' => 'Kota Yogyakarta, DIY',
                'latitude' => -7.7928,
                'longitude' => 110.3658,
                'price_estimate' => 25000,
                'opening_hours' => '08.00 - 23.00 WIB',
            ],
            [
                'name' => 'Taman Nasional Komodo',
                'category' => 'lainnya',
                'description' => 'Habitat alami kadal purba terbesar di dunia, komodo dragon, yang dipadukan dengan pesona pulau-pulau eksotis seperti Pulau Padar dan Pantai Pink yang menawan.',
                'location_name' => 'Manggarai Barat, NTT',
                'latitude' => -8.5447,
                'longitude' => 119.4930,
                'price_estimate' => 150000,
                'opening_hours' => '06.00 - 17.00 WITA',
            ],
            [
                'name' => 'Danau Toba & Pulau Samosir',
                'category' => 'budaya',
                'description' => 'Danau vulkanik kaldera terbesar di dunia dengan panorama memukau dan kekayaan budaya suku Batak Toba di Desa Tomok dan Ambarita di Pulau Samosir.',
                'location_name' => 'Sumatera Utara',
                'latitude' => 2.6845,
                'longitude' => 98.8756,
                'price_estimate' => 20000,
                'opening_hours' => '24 Jam',
            ],
            [
                'name' => 'Pantai Tanjung Tinggi',
                'category' => 'pantai',
                'description' => 'Pantai eksotis dengan formasi batu granit raksasa berumur jutaan tahun, air laut toska jernih, dan pasir putih lembut tempat syuting film Laskar Pelangi.',
                'location_name' => 'Belitung, Bangka Belitung',
                'latitude' => -2.5768,
                'longitude' => 107.7126,
                'price_estimate' => 15000,
                'opening_hours' => '06.00 - 18.00 WIB',
            ],
            [
                'name' => 'Kawasan Wisata Kintamani',
                'category' => 'gunung',
                'description' => 'Kawasan dataran tinggi di Bali yang menyuguhkan pemandangan Gunung Batur dan Danau Batur, udara sejuk pegunungan, serta deretan kafe estetik dengan latar awan.',
                'location_name' => 'Bangli, Bali',
                'latitude' => -8.2435,
                'longitude' => 115.3341,
                'price_estimate' => 25000,
                'opening_hours' => '06.00 - 19.00 WITA',
            ],
        ];

        $destinations = [];
        foreach ($destinationsData as $data) {
            $destinations[] = Destination::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                array_merge($data, [
                    'slug' => Str::slug($data['name']),
                    'created_by' => $admin->id,
                ])
            );
        }

        // 3. Create Sample Reviews
        $sampleReviews = [
            [
                'user_id' => $user->id,
                'destination_id' => $destinations[0]->id, // Pantai Kuta
                'rating' => 5,
                'comment' => 'Sunset di sini tidak pernah mengecewakan! Sangat ramai tapi suasananya selalu hidup.',
            ],
            [
                'user_id' => $traveler2->id,
                'destination_id' => $destinations[0]->id,
                'rating' => 4,
                'comment' => 'Bagus untuk pemula yang ingin belajar surfing. Jangan lupa sewa payung jika siang.',
            ],
            [
                'user_id' => $user->id,
                'destination_id' => $destinations[1]->id, // Gunung Bromo
                'rating' => 5,
                'comment' => 'Pengalaman melihat sunrise di Bromo luar biasa magis. Jangan lupa bawa jaket tebal karena sangat dingin.',
            ],
            [
                'user_id' => $traveler2->id,
                'destination_id' => $destinations[2]->id, // Candi Borobudur
                'rating' => 5,
                'comment' => 'Arsitektur warisan budaya nusantara yang sangat mengagumkan dan terawat dengan baik.',
            ],
            [
                'user_id' => $user->id,
                'destination_id' => $destinations[3]->id, // Malioboro
                'rating' => 4,
                'comment' => 'Suasana malam Yogyakarta sangat terasa di sini. Gudeg dan wedang ronde-nya juara!',
            ],
        ];

        foreach ($sampleReviews as $rev) {
            Review::updateOrCreate(
                ['user_id' => $rev['user_id'], 'destination_id' => $rev['destination_id']],
                $rev
            );
        }

        // 4. Create Sample Favorites
        Favorite::updateOrCreate(
            ['user_id' => $user->id, 'destination_id' => $destinations[0]->id]
        );
        Favorite::updateOrCreate(
            ['user_id' => $user->id, 'destination_id' => $destinations[1]->id]
        );

        // 5. Create Sample Itinerary for User
        $itinerary = Itinerary::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Eksplorasi Pesona Pulau Dewata 2026'],
            [
                'start_date' => now()->addDays(7)->toDateString(),
                'end_date' => now()->addDays(9)->toDateString(),
            ]
        );

        // Add items: Day 1 (Pantai Kuta), Day 2 (Kintamani)
        ItineraryItem::updateOrCreate(
            ['itinerary_id' => $itinerary->id, 'destination_id' => $destinations[0]->id],
            [
                'day_number' => 1,
                'order_in_day' => 1,
                'estimated_travel_minutes' => null,
                'notes' => 'Tiba di Bali, check-in hotel, lalu santai menikmati senja di Pantai Kuta.',
            ]
        );

        ItineraryItem::updateOrCreate(
            ['itinerary_id' => $itinerary->id, 'destination_id' => $destinations[7]->id], // Kintamani
            [
                'day_number' => 2,
                'order_in_day' => 1,
                'estimated_travel_minutes' => 75,
                'notes' => 'Pagi hari berangkat menuju Kintamani untuk sarapan dengan view Gunung Batur.',
            ]
        );
    }
}
