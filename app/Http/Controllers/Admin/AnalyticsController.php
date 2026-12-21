<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller endpoint JSON untuk Dashboard Analitik Admin (Chart.js).
 * Menghindari fungsi tanggal spesifik DBMS (DATE_FORMAT/strftime)
 * agar kompatibel di SQLite maupun MySQL.
 */
class AnalyticsController extends Controller
{
    private const CATEGORY_LABELS = [
        'pantai' => 'Pantai',
        'gunung' => 'Gunung',
        'budaya' => 'Budaya',
        'kuliner' => 'Kuliner',
        'lainnya' => 'Lainnya',
    ];

    private const MONTH_LABELS_ID = [
        '01' => 'Jan',
        '02' => 'Feb',
        '03' => 'Mar',
        '04' => 'Apr',
        '05' => 'Mei',
        '06' => 'Jun',
        '07' => 'Jul',
        '08' => 'Agu',
        '09' => 'Sep',
        '10' => 'Okt',
        '11' => 'Nov',
        '12' => 'Des',
    ];

    public function index(Request $request): JsonResponse
    {
        $requestedMonths = (int) $request->query('months', 6);
        $months = in_array($requestedMonths, [3, 6, 12], true) ? $requestedMonths : 6;

        return response()->json([
            'category_distribution' => $this->getCategoryDistribution(),
            'satisfaction_rating' => $this->getSatisfactionRating(),
            'data_growth' => $this->getDataGrowth($months),
        ]);
    }

    /**
     * Grafik 1: Distribusi destinasi per kategori.
     */
    private function getCategoryDistribution(): array
    {
        $counts = Destination::query()
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        $labels = [];
        $data = [];
        $keys = [];

        foreach (self::CATEGORY_LABELS as $key => $label) {
            $keys[] = $key;
            $labels[] = $label;
            $data[] = (int) ($counts[$key] ?? 0);
        }

        return [
            'keys' => $keys,
            'labels' => $labels,
            'data' => $data,
            'total' => array_sum($data),
        ];
    }

    /**
     * Grafik 2: Rata-rata rating kepuasan wisatawan (per kategori & distribusi bintang).
     */
    private function getSatisfactionRating(): array
    {
        $activeReviewsBase = Review::query()
            ->join('destinations', 'reviews.destination_id', '=', 'destinations.id')
            ->whereNull('destinations.deleted_at');

        $perCategory = (clone $activeReviewsBase)
            ->select(
                'destinations.category',
                DB::raw('AVG(reviews.rating) as avg_rating'),
                DB::raw('COUNT(reviews.id) as review_count')
            )
            ->groupBy('destinations.category')
            ->get()
            ->keyBy('category');

        $categoryLabels = [];
        $categoryAverages = [];
        $categoryCounts = [];

        foreach (self::CATEGORY_LABELS as $key => $label) {
            $row = $perCategory->get($key);
            $categoryLabels[] = $label;
            $categoryAverages[] = $row ? round((float) $row->avg_rating, 2) : 0.0;
            $categoryCounts[] = $row ? (int) $row->review_count : 0;
        }

        $starRows = (clone $activeReviewsBase)
            ->select('reviews.rating', DB::raw('COUNT(reviews.id) as total'))
            ->groupBy('reviews.rating')
            ->pluck('total', 'rating');

        $starLabels = [];
        $starCounts = [];
        $weightedSum = 0;

        foreach (range(1, 5) as $star) {
            $count = (int) ($starRows[$star] ?? 0);
            $starLabels[] = $star.' Bintang';
            $starCounts[] = $count;
            $weightedSum += $star * $count;
        }

        $totalReviews = array_sum($starCounts);
        $overallAverage = $totalReviews > 0 ? round($weightedSum / $totalReviews, 2) : 0.0;

        return [
            'overall_average' => $overallAverage,
            'total_reviews' => $totalReviews,
            'per_category' => [
                'labels' => $categoryLabels,
                'averages' => $categoryAverages,
                'counts' => $categoryCounts,
            ],
            'star_distribution' => [
                'labels' => $starLabels,
                'counts' => $starCounts,
            ],
        ];
    }

    /**
     * Grafik 3: Statistik pertumbuhan data per bulan & kumulatif.
     */
    private function getDataGrowth(int $months): array
    {
        // Panggil startOfMonth() terlebih dulu agar aman dari overflow tanggal 29/30/31
        $startDate = Carbon::now()->startOfMonth()->subMonths($months - 1);
        $endDate = Carbon::now()->endOfMonth();

        $monthKeys = [];
        $labels = [];
        $cursor = $startDate->copy();

        for ($i = 0; $i < $months; $i++) {
            $monthKeys[] = $cursor->format('Y-m');
            $monthName = self::MONTH_LABELS_ID[$cursor->format('m')] ?? $cursor->format('M');
            $labels[] = $monthName.' '.$cursor->format('Y');
            $cursor->addMonth();
        }

        $entities = [
            'users' => User::class,
            'destinations' => Destination::class,
            'itineraries' => Itinerary::class,
            'reviews' => Review::class,
        ];

        $monthly = [];
        $cumulative = [];

        foreach ($entities as $key => $modelClass) {
            $buckets = array_fill_keys($monthKeys, 0);

            $baseQuery = $modelClass::query();
            if ($modelClass === Review::class) {
                $baseQuery->whereHas('destination');
            }

            $timestamps = (clone $baseQuery)
                ->where('created_at', '>=', $startDate)
                ->where('created_at', '<=', $endDate)
                ->pluck('created_at');

            foreach ($timestamps as $createdAt) {
                $bucketKey = Carbon::parse($createdAt)->format('Y-m');
                if (array_key_exists($bucketKey, $buckets)) {
                    $buckets[$bucketKey]++;
                }
            }

            $monthlySeries = array_values($buckets);
            $monthly[$key] = $monthlySeries;

            $runningTotal = (clone $baseQuery)
                ->where('created_at', '<', $startDate)
                ->count();

            $cumulativeSeries = [];
            foreach ($monthlySeries as $count) {
                $runningTotal += $count;
                $cumulativeSeries[] = $runningTotal;
            }

            $cumulative[$key] = $cumulativeSeries;
        }

        return [
            'months' => $months,
            'labels' => $labels,
            'monthly' => $monthly,
            'cumulative' => $cumulative,
        ];
    }
}
