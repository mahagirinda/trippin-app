<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use App\Services\DeepSeekService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(DeepSeekService $deepSeekService): View
    {
        $featuredDestinations = Destination::with(['reviews'])
            ->withCount('reviews')
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'destinations_count' => Destination::count(),
            'users_count' => User::count(),
            'reviews_count' => Review::count(),
            'itineraries_count' => Itinerary::count(),
        ];

        $slides = $this->heroSlides();
        $vibes = $this->vibeCollections();
        $faqs = $this->faqs($deepSeekService->isConfigured());

        return view('landing', compact('featuredDestinations', 'stats', 'slides', 'vibes', 'faqs'));
    }

    /**
     * Destinasi unggulan nusantara untuk carousel beranda.
     *
     * @return array<int, array<string, string>>
     */
    private function heroSlides(): array
    {
        return [
            [
                'name' => 'Raja Ampat',
                'location' => 'Papua Barat Daya',
                'category' => 'Bahari',
                'emoji' => '🐠',
                'tagline' => 'Gugusan pulau karang dengan keanekaragaman laut terkaya di dunia, surga bagi penyelam dan pencinta alam.',
                'from' => '#0ea5e9',
                'to' => '#0f766e',
            ],
            [
                'name' => 'Candi Borobudur',
                'location' => 'Magelang, Jawa Tengah',
                'category' => 'Budaya',
                'emoji' => '🏛️',
                'tagline' => 'Candi Buddha megah abad ke-9 yang paling indah dinikmati saat matahari terbit di atas kabut pagi.',
                'from' => '#f59e0b',
                'to' => '#b45309',
            ],
            [
                'name' => 'Gunung Bromo',
                'location' => 'Jawa Timur',
                'category' => 'Pendakian',
                'emoji' => '⛰️',
                'tagline' => 'Lautan pasir dan kawah aktif dengan pemandangan sunrise dari Penanjakan yang tak terlupakan.',
                'from' => '#6366f1',
                'to' => '#334155',
            ],
            [
                'name' => 'Labuan Bajo',
                'location' => 'Nusa Tenggara Timur',
                'category' => 'Petualangan',
                'emoji' => '🦎',
                'tagline' => 'Gerbang menuju Taman Nasional Komodo dengan pulau-pulau savana, pantai pink, dan sunset yang memukau.',
                'from' => '#10b981',
                'to' => '#0369a1',
            ],
            [
                'name' => 'Danau Toba',
                'location' => 'Sumatera Utara',
                'category' => 'Alam & Budaya',
                'emoji' => '🌋',
                'tagline' => 'Danau vulkanik terbesar di Asia Tenggara dengan Pulau Samosir dan budaya Batak yang kaya.',
                'from' => '#14b8a6',
                'to' => '#1e3a8a',
            ],
        ];
    }

    /**
     * Kurasi suasana liburan untuk tab di beranda.
     *
     * @return array<string, array<string, mixed>>
     */
    private function vibeCollections(): array
    {
        return [
            'pantai' => [
                'label' => 'Pantai Romantis',
                'emoji' => '🏖️',
                'description' => 'Pasir lembut, laut biru, dan senja yang cocok untuk liburan berdua.',
                'places' => [
                    ['name' => 'Pantai Nihiwatu', 'location' => 'Sumba, NTT', 'note' => 'Pantai sepi dengan ombak kelas dunia dan suasana eksklusif.'],
                    ['name' => 'Gili Trawangan', 'location' => 'Lombok, NTB', 'note' => 'Pulau tanpa kendaraan bermotor, cocok untuk bersepeda dan menikmati sunset.'],
                    ['name' => 'Pantai Kelingking', 'location' => 'Nusa Penida, Bali', 'note' => 'Tebing berbentuk dinosaurus dengan panorama laut yang dramatis.'],
                ],
            ],
            'pendakian' => [
                'label' => 'Pendakian',
                'emoji' => '🥾',
                'description' => 'Jalur-jalur menantang dengan pemandangan puncak dan matahari terbit.',
                'places' => [
                    ['name' => 'Gunung Rinjani', 'location' => 'Lombok, NTB', 'note' => 'Puncak 3.726 mdpl dengan danau kawah Segara Anak.'],
                    ['name' => 'Gunung Bromo', 'location' => 'Jawa Timur', 'note' => 'Jalur singkat yang ramah pemula dengan lautan pasir.'],
                    ['name' => 'Gunung Batur', 'location' => 'Kintamani, Bali', 'note' => 'Trekking subuh untuk melihat matahari terbit di atas danau.'],
                ],
            ],
            'kuliner' => [
                'label' => 'Kuliner Tradisional',
                'emoji' => '🍲',
                'description' => 'Cicipi cita rasa asli daerah, dari warung sederhana sampai sajian khas.',
                'places' => [
                    ['name' => 'Rawon', 'location' => 'Surabaya, Jawa Timur', 'note' => 'Sup daging berkuah hitam dari kluwek dengan aroma rempah khas.'],
                    ['name' => 'Gudeg', 'location' => 'Yogyakarta', 'note' => 'Nangka muda dimasak manis dalam santan, disantap dengan krecek dan telur.'],
                    ['name' => 'Rendang', 'location' => 'Sumatera Barat', 'note' => 'Daging dimasak perlahan dengan santan dan bumbu hingga kering dan gurih.'],
                ],
            ],
        ];
    }

    /**
     * Pertanyaan umum untuk accordion FAQ.
     *
     * @return array<int, array<string, string>>
     */
    private function faqs(bool $aiEnabled = false): array
    {
        $items = [
            [
                'question' => 'Apakah Tripin gratis digunakan?',
                'answer' => 'Ya. Kamu bisa mendaftar, menjelajahi katalog, dan menyusun rencana perjalanan tanpa biaya.',
            ],
            [
                'question' => 'Bagaimana jarak dan waktu tempuh dihitung?',
                'answer' => 'Jarak antardestinasi dihitung dari koordinat lokasi memakai rumus Haversine, lalu diubah menjadi estimasi menit perjalanan. Angkanya perkiraan dan bisa berbeda dengan rute jalan sebenarnya.',
            ],
            [
                'question' => 'Dari mana data cuaca berasal?',
                'answer' => 'Data cuaca diambil dari Open-Meteo dan disimpan sementara selama 30 menit supaya halaman tetap cepat.',
            ],
            [
                'question' => 'Apakah saya perlu akun untuk memakai Tripin?',
                'answer' => 'Katalog destinasi bisa dilihat tanpa akun. Untuk menyimpan rencana perjalanan, favorit, dan ulasan, kamu perlu masuk atau mendaftar terlebih dahulu.',
            ],
            [
                'question' => 'Bisakah saya menyusun rencana untuk beberapa hari?',
                'answer' => 'Bisa. Kamu dapat mengatur destinasi per hari, mengubah urutan kunjungan, dan menambahkan catatan di setiap perhentian.',
            ],
        ];

        if ($aiEnabled) {
            $items[] = [
                'question' => 'Bagaimana cara kerja Trippin Assistant?',
                'answer' => 'Trippin Assistant membantu mencari destinasi dengan bahasa sehari-hari, merangkum ulasan pengunjung, menyusun itinerary otomatis dari katalog destinasi, serta menganalisis kepadatan jadwal, cuaca, budget, dan packing list.',
            ];
        }

        return $items;
    }
}
