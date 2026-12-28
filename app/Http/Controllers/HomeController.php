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
        $featuredDestinations = Destination::with(['reviews', 'images'])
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
        $indonesiaGallery = $this->indonesiaGallery();
        $vibes = $this->vibeCollections();
        $faqs = $this->faqs($deepSeekService->isConfigured());

        return view('landing', compact('featuredDestinations', 'stats', 'slides', 'indonesiaGallery', 'vibes', 'faqs'));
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
                'pexels_query' => 'Raja Ampat island Indonesia aerial',
                'pexels_category' => 'pantai',
                'search_term' => 'Raja Ampat',
            ],
            [
                'name' => 'Candi Borobudur',
                'location' => 'Magelang, Jawa Tengah',
                'category' => 'Budaya',
                'emoji' => '🏛️',
                'tagline' => 'Candi Buddha megah abad ke-9 yang paling indah dinikmati saat matahari terbit di atas kabut pagi.',
                'from' => '#f59e0b',
                'to' => '#b45309',
                'pexels_query' => 'Borobudur temple Indonesia sunrise',
                'pexels_category' => 'budaya',
                'search_term' => 'Borobudur',
            ],
            [
                'name' => 'Gunung Bromo',
                'location' => 'Jawa Timur',
                'category' => 'Pendakian',
                'emoji' => '⛰️',
                'tagline' => 'Lautan pasir dan kawah aktif dengan pemandangan sunrise dari Penanjakan yang tak terlupakan.',
                'from' => '#6366f1',
                'to' => '#334155',
                'pexels_query' => 'Mount Bromo volcano Indonesia',
                'pexels_category' => 'gunung',
                'search_term' => 'Bromo',
            ],
            [
                'name' => 'Labuan Bajo',
                'location' => 'Nusa Tenggara Timur',
                'category' => 'Petualangan',
                'emoji' => '🦎',
                'tagline' => 'Gerbang menuju Taman Nasional Komodo dengan pulau-pulau savana, pantai pink, dan sunset yang memukau.',
                'from' => '#10b981',
                'to' => '#0369a1',
                'pexels_query' => 'Komodo Padar Island Indonesia',
                'pexels_category' => 'pantai',
                'search_term' => 'Komodo',
            ],
            [
                'name' => 'Danau Toba',
                'location' => 'Sumatera Utara',
                'category' => 'Alam & Budaya',
                'emoji' => '🌋',
                'tagline' => 'Danau vulkanik terbesar di Asia Tenggara dengan Pulau Samosir dan budaya Batak yang kaya.',
                'from' => '#14b8a6',
                'to' => '#1e3a8a',
                'pexels_query' => 'Lake Toba Sumatra Indonesia',
                'pexels_category' => 'budaya',
                'search_term' => 'Danau Toba',
            ],
        ];
    }

    /**
     * Galeri visual daerah pariwisata ikonik Indonesia untuk beranda.
     *
     * @return array<int, array<string, mixed>>
     */
    private function indonesiaGallery(): array
    {
        return [
            [
                'slug' => 'bali-ubud-penida',
                'name' => 'Bali — Ubud & Nusa Penida',
                'region' => 'Pulau Dewata',
                'badge' => 'Paling Populer',
                'tagline' => 'Terasering hijau, pura tepi tebing, dan pantai biru toska yang mendunia.',
                'pexels_query' => 'Nusa Penida Kelingking beach Bali',
                'pexels_category' => 'pantai',
                'search_term' => 'Bali',
                'emoji' => '🏝️',
                'gradient' => 'from-emerald-600 via-teal-700 to-sky-800',
                'featured' => true,
            ],
            [
                'slug' => 'raja-ampat-papua',
                'name' => 'Kepulauan Raja Ampat',
                'region' => 'Papua Barat Daya',
                'badge' => 'Surga Bahari',
                'tagline' => 'Gugusan karst zamrud dan terumbu karang terkaya di nusantara.',
                'pexels_query' => 'Raja Ampat island Indonesia aerial',
                'pexels_category' => 'pantai',
                'search_term' => 'Raja Ampat',
                'emoji' => '🐠',
                'gradient' => 'from-cyan-600 via-teal-700 to-emerald-800',
                'featured' => false,
            ],
            [
                'slug' => 'labuan-bajo-padar',
                'name' => 'Labuan Bajo & Pulau Padar',
                'region' => 'Nusa Tenggara Timur',
                'badge' => 'Eksotis',
                'tagline' => 'Bukit savana dengan tiga teluk ikonik dan habitat asli Komodo.',
                'pexels_query' => 'Labuan Bajo Padar Island Indonesia',
                'pexels_category' => 'pantai',
                'search_term' => 'Komodo',
                'emoji' => '🦎',
                'gradient' => 'from-amber-600 via-orange-700 to-teal-800',
                'featured' => false,
            ],
            [
                'slug' => 'bromo-tengger-semeru',
                'name' => 'Gunung Bromo',
                'region' => 'Jawa Timur',
                'badge' => 'Sunrise Ikonik',
                'tagline' => 'Kaldera dramatis, lautan pasir, dan siluet fajar di atas awan.',
                'pexels_query' => 'Mount Bromo volcano Indonesia',
                'pexels_category' => 'gunung',
                'search_term' => 'Bromo',
                'emoji' => '⛰️',
                'gradient' => 'from-indigo-600 via-slate-700 to-amber-700',
                'featured' => false,
            ],
            [
                'slug' => 'yogyakarta-borobudur',
                'name' => 'Borobudur & Yogyakarta',
                'region' => 'Jawa Tengah & DIY',
                'badge' => 'Warisan Budaya',
                'tagline' => 'Kemegahan candi bersejarah berpadu hangatnya kuliner legendaris.',
                'pexels_query' => 'Borobudur temple Indonesia sunrise',
                'pexels_category' => 'budaya',
                'search_term' => 'Yogyakarta',
                'emoji' => '🏛️',
                'gradient' => 'from-amber-600 via-stone-700 to-emerald-800',
                'featured' => false,
            ],
            [
                'slug' => 'belitung-toba-nusantara',
                'name' => 'Belitung & Danau Toba',
                'region' => 'Sumatera',
                'badge' => 'Alam Nusantara',
                'tagline' => 'Batu granit purba di tepi laut jernih hingga kaldera vulkanik megah.',
                'pexels_query' => 'Belitung granite rocks tropical beach',
                'pexels_category' => 'pantai',
                'search_term' => 'Belitung',
                'emoji' => '🌊',
                'gradient' => 'from-sky-600 via-cyan-700 to-slate-800',
                'featured' => false,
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
                'category' => 'pantai',
                'description' => 'Pasir lembut, laut biru, dan senja yang cocok untuk liburan berdua.',
                'places' => [
                    ['name' => 'Pantai Nihiwatu', 'location' => 'Sumba, NTT', 'note' => 'Pantai sepi dengan ombak kelas dunia dan suasana eksklusif.', 'pexels_query' => 'Sumba exotic beach Indonesia'],
                    ['name' => 'Gili Trawangan', 'location' => 'Lombok, NTB', 'note' => 'Pulau tanpa kendaraan bermotor, cocok untuk bersepeda dan menikmati sunset.', 'pexels_query' => 'Gili Islands tropical beach Lombok'],
                    ['name' => 'Pantai Kelingking', 'location' => 'Nusa Penida, Bali', 'note' => 'Tebing berbentuk dinosaurus dengan panorama laut yang dramatis.', 'pexels_query' => 'Nusa Penida Kelingking beach Bali'],
                ],
            ],
            'pendakian' => [
                'label' => 'Pendakian',
                'emoji' => '🥾',
                'category' => 'gunung',
                'description' => 'Jalur-jalur menantang dengan pemandangan puncak dan matahari terbit.',
                'places' => [
                    ['name' => 'Gunung Rinjani', 'location' => 'Lombok, NTB', 'note' => 'Puncak 3.726 mdpl dengan danau kawah Segara Anak.', 'pexels_query' => 'Mount Rinjani mountain Lombok Indonesia'],
                    ['name' => 'Gunung Bromo', 'location' => 'Jawa Timur', 'note' => 'Jalur singkat yang ramah pemula dengan lautan pasir.', 'pexels_query' => 'Mount Bromo volcano Indonesia'],
                    ['name' => 'Gunung Batur', 'location' => 'Kintamani, Bali', 'note' => 'Trekking subuh untuk melihat matahari terbit di atas danau.', 'pexels_query' => 'Mount Batur lake sunrise Bali'],
                ],
            ],
            'kuliner' => [
                'label' => 'Kuliner Tradisional',
                'emoji' => '🍲',
                'category' => 'kuliner',
                'description' => 'Cicipi cita rasa asli daerah, dari warung sederhana sampai sajian khas.',
                'places' => [
                    ['name' => 'Rawon', 'location' => 'Surabaya, Jawa Timur', 'note' => 'Sup daging berkuah hitam dari kluwek dengan aroma rempah khas.', 'pexels_query' => 'Indonesian beef soup culinary bowl'],
                    ['name' => 'Gudeg', 'location' => 'Yogyakarta', 'note' => 'Nangka muda dimasak manis dalam santan, disantap dengan krecek dan telur.', 'pexels_query' => 'Indonesian traditional rice meal culinary'],
                    ['name' => 'Rendang', 'location' => 'Sumatera Barat', 'note' => 'Daging dimasak perlahan dengan santan dan bumbu hingga kering dan gurih.', 'pexels_query' => 'Indonesian spicy beef curry dish'],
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
