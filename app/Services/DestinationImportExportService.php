<?php

namespace App\Services;

use App\Models\Destination;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [IMPROVISASI - Task 2]
 * Service handler ekspor, template, dan impor massal data destinasi (CSV UTF-8 + BOM).
 * Dirancang terpisah agar mudah diperluas ke format .xlsx (OpenSpout/PhpSpreadsheet)
 * tanpa mengubah controller, validasi, maupun struktur laporan UI.
 */
class DestinationImportExportService
{
    private const MAX_IMPORT_ROWS = 1000;

    private const EXPORT_HEADERS = [
        'id',
        'name',
        'slug',
        'category',
        'location_name',
        'latitude',
        'longitude',
        'price_estimate',
        'opening_hours',
        'description',
        'average_rating',
        'reviews_count',
        'created_at',
    ];

    private const TEMPLATE_HEADERS = [
        'name',
        'category',
        'location_name',
        'latitude',
        'longitude',
        'price_estimate',
        'opening_hours',
        'description',
    ];

    private const REQUIRED_IMPORT_HEADERS = [
        'name',
        'category',
        'location_name',
        'latitude',
        'longitude',
        'description',
    ];

    /**
     * Alias header umum (Indonesia & Inggris) agar file spreadsheet fleksibel.
     */
    private const HEADER_ALIASES = [
        'nama' => 'name',
        'nama_destinasi' => 'name',
        'destination_name' => 'name',
        'kategori' => 'category',
        'lokasi' => 'location_name',
        'location' => 'location_name',
        'kota' => 'location_name',
        'lat' => 'latitude',
        'lintang' => 'latitude',
        'lng' => 'longitude',
        'lon' => 'longitude',
        'long' => 'longitude',
        'bujur' => 'longitude',
        'harga' => 'price_estimate',
        'harga_tiket' => 'price_estimate',
        'tiket' => 'price_estimate',
        'price' => 'price_estimate',
        'jam_buka' => 'opening_hours',
        'jam_operasional' => 'opening_hours',
        'deskripsi' => 'description',
        'keterangan' => 'description',
    ];

    public function exportCsv(?string $search = null, ?string $category = null): StreamedResponse
    {
        $query = Destination::query()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('location_name', 'like', $term);
            });
        }

        if ($category !== null && trim($category) !== '') {
            $query->where('category', strtolower(trim($category)));
        }

        $destinations = $query->latest()->get();
        $filename = 'trippin-destinations-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($destinations) {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar karakter khusus terbaca rapi saat dibuka di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            // Parameter escape '' wajib di PHP 8.4 agar bebas deprecation notice
            fputcsv($handle, self::EXPORT_HEADERS, ',', '"', '');

            foreach ($destinations as $item) {
                $row = [
                    $item->id,
                    $this->sanitizeCsvCell($item->name),
                    $this->sanitizeCsvCell($item->slug),
                    $this->sanitizeCsvCell($item->category),
                    $this->sanitizeCsvCell($item->location_name),
                    $item->latitude,
                    $item->longitude,
                    $item->price_estimate ?? '',
                    $this->sanitizeCsvCell($item->opening_hours ?? ''),
                    $this->sanitizeCsvCell($item->description),
                    $item->reviews_avg_rating !== null ? round((float) $item->reviews_avg_rating, 1) : 0,
                    $item->reviews_count ?? 0,
                    $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ];

                fputcsv($handle, $row, ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function downloadTemplateCsv(): StreamedResponse
    {
        $filename = 'template-impor-destinasi-trippin.csv';

        $sampleRows = [
            [
                'Pura Tanah Lot',
                'budaya',
                'Tabanan, Bali',
                -8.621213,
                115.086807,
                30000,
                '07:00 - 19:00 WITA',
                'Pura ikonik di atas batu karang pesisir barat Bali dengan panorama matahari terbenam.',
            ],
            [
                'Gunung Bromo',
                'gunung',
                'Probolinggo, Jawa Timur',
                -7.942494,
                112.953012,
                54000,
                '24 Jam',
                'Kawasan pegunungan vulkanik terkenal dengan lautan pasir dan pemandangan matahari terbit.',
            ],
            [
                'Pantai Pink Labuan Bajo',
                'pantai',
                'Manggarai Barat, NTT',
                -8.601389,
                119.520556,
                150000,
                '06:00 - 18:00 WITA',
                'Pantai berpasir merah muda langka di kawasan Taman Nasional Komodo.',
            ],
        ];

        return response()->streamDownload(function () use ($sampleRows) {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::TEMPLATE_HEADERS, ',', '"', '');

            foreach ($sampleRows as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Memproses impor massal CSV destinasi dengan laporan per baris.
     *
     * @return array{imported:int, skipped:int, failed:int, details:array<int, array{row:int, name:string, status:string, message:string}>}
     */
    public function importCsv(UploadedFile $file, int $userId, bool $skipDuplicates = true): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('File CSV tidak dapat dibaca oleh server.');
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        try {
            // Cari baris header pertama yang tidak kosong untuk deteksi delimiter
            $rawHeaderLine = null;
            $lineNumber = 0;

            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $cleanLine = $this->stripBom(trim($line));
                if ($cleanLine !== '') {
                    $rawHeaderLine = $cleanLine;
                    break;
                }
            }

            if ($rawHeaderLine === null) {
                throw new RuntimeException('File CSV kosong. Unduh template untuk melihat format yang benar.');
            }

            $delimiter = $this->detectDelimiter($rawHeaderLine);
            $parsedHeaders = str_getcsv($rawHeaderLine, $delimiter, '"', '');
            $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $parsedHeaders);

            $missingHeaders = array_diff(self::REQUIRED_IMPORT_HEADERS, $headers);
            if (! empty($missingHeaders)) {
                throw new RuntimeException(
                    'Kolom wajib tidak lengkap: '.implode(', ', $missingHeaders).'. Pastikan header sesuai template CSV.'
                );
            }

            $summary = [
                'imported' => 0,
                'skipped' => 0,
                'failed' => 0,
                'details' => [],
            ];

            $seenNamesInBatch = [];
            $processedRows = 0;

            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $lineNumber++;

                // Lewati baris kosong
                if (count($row) === 1 && trim((string) ($row[0] ?? '')) === '') {
                    continue;
                }

                $processedRows++;
                if ($processedRows > self::MAX_IMPORT_ROWS) {
                    $summary['failed']++;
                    $summary['details'][] = [
                        'row' => $lineNumber,
                        'name' => '-',
                        'status' => 'failed',
                        'message' => 'Batas maksimal '.self::MAX_IMPORT_ROWS.' baris per unggahan tercapai. Pecah file menjadi beberapa bagian.',
                    ];
                    break;
                }

                // Pastikan panjang kolom selalu sama dengan header agar array_combine aman
                $alignedRow = array_pad(array_slice($row, 0, count($headers)), count($headers), null);
                $assoc = array_combine($headers, $alignedRow);

                $payload = [
                    'name' => trim((string) ($assoc['name'] ?? '')),
                    'category' => Str::lower(trim((string) ($assoc['category'] ?? ''))),
                    'location_name' => trim((string) ($assoc['location_name'] ?? '')),
                    'latitude' => $this->normalizeCoordinate($assoc['latitude'] ?? null),
                    'longitude' => $this->normalizeCoordinate($assoc['longitude'] ?? null),
                    'price_estimate' => $this->normalizePrice($assoc['price_estimate'] ?? null),
                    'opening_hours' => $this->nullableTrim($assoc['opening_hours'] ?? null),
                    'description' => trim((string) ($assoc['description'] ?? '')),
                ];

                $displayName = $payload['name'] !== '' ? $payload['name'] : '(Tanpa Nama)';

                $validator = Validator::make($payload, [
                    'name' => ['required', 'string', 'max:255'],
                    'category' => ['required', 'in:pantai,gunung,budaya,kuliner,lainnya'],
                    'description' => ['required', 'string'],
                    'location_name' => ['required', 'string', 'max:255'],
                    'latitude' => ['required', 'numeric', 'between:-90,90'],
                    'longitude' => ['required', 'numeric', 'between:-180,180'],
                    'price_estimate' => ['nullable', 'integer', 'min:0'],
                    'opening_hours' => ['nullable', 'string', 'max:255'],
                ], [
                    'category.in' => 'Kategori harus salah satu dari: pantai, gunung, budaya, kuliner, lainnya.',
                    'latitude.between' => 'Latitude harus di antara -90 sampai 90.',
                    'longitude.between' => 'Longitude harus di antara -180 sampai 180.',
                    'price_estimate.integer' => 'Harga tiket harus berupa angka bulat tanpa desimal.',
                ]);

                if ($validator->fails()) {
                    $summary['failed']++;
                    $summary['details'][] = [
                        'row' => $lineNumber,
                        'name' => $displayName,
                        'status' => 'failed',
                        'message' => implode(' ', $validator->errors()->all()),
                    ];
                    continue;
                }

                $validData = $validator->validated();
                $lowerName = Str::lower($validData['name']);

                if ($skipDuplicates) {
                    $existsInDb = Destination::query()
                        ->whereRaw('LOWER(name) = ?', [$lowerName])
                        ->exists();

                    if ($existsInDb || isset($seenNamesInBatch[$lowerName])) {
                        $summary['skipped']++;
                        $summary['details'][] = [
                            'row' => $lineNumber,
                            'name' => $displayName,
                            'status' => 'skipped',
                            'message' => 'Dilewati karena nama destinasi sudah ada.',
                        ];
                        continue;
                    }
                }

                $baseSlug = Str::slug($validData['name']) ?: 'destinasi-'.Str::lower(Str::random(6));
                $slug = $baseSlug;
                $counter = 1;
// [IMPROVISASI - Task 4] Sertakan data trashed agar tidak bentrok UNIQUE slug
                while (Destination::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$counter++;
                }

                Destination::create([
                    ...$validData,
                    'slug' => $slug,
                    'created_by' => $userId,
                ]);

                $seenNamesInBatch[$lowerName] = true;
                $summary['imported']++;
            }

            return $summary;
        } finally {
            fclose($handle);
        }
    }

    private function detectDelimiter(string $firstLine): string
    {
        $candidates = [',', ';', "\t"];
        $best = ',';
        $maxCount = -1;

        foreach ($candidates as $delimiter) {
            $count = count(str_getcsv($firstLine, $delimiter, '"', ''));
            if ($count > $maxCount) {
                $maxCount = $count;
                $best = $delimiter;
            }
        }

        return $best;
    }

    private function stripBom(string $text): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    }

    private function normalizeHeader(string $header): string
    {
        $normalized = $this->stripBom(trim($header));
        $normalized = Str::lower($normalized);
        $normalized = preg_replace('/[\s\-]+/', '_', $normalized) ?? $normalized;
        $normalized = preg_replace('/[^a-z0-9_]/', '', $normalized) ?? $normalized;

        return self::HEADER_ALIASES[$normalized] ?? $normalized;
    }

    private function normalizeCoordinate(mixed $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = trim((string) $raw);
        if ($cleaned === '') {
            return null;
        }

        // Tangani desimal koma dari Excel regional Indonesia (contoh: "-8,6212")
        if (preg_match('/^-?\d+,\d+$/', $cleaned)) {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return $cleaned;
    }

    private function normalizePrice(mixed $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = trim((string) $raw);
        if ($cleaned === '' || in_array(Str::lower($cleaned), ['gratis', 'free', '-'], true)) {
            return null;
        }

        $cleaned = preg_replace('/\b(rp|idr)\b\.?/i', '', $cleaned) ?? $cleaned;
        $cleaned = str_replace(' ', '', trim($cleaned));

        if (preg_match('/^\d{1,3}(\.\d{3})+,0+$/', $cleaned)) {
            $cleaned = preg_replace('/,0+$/', '', $cleaned) ?? $cleaned;
            return (int) str_replace('.', '', $cleaned);
        }

        if (preg_match('/^\d+\.0+$/', $cleaned)) {
            return (int) explode('.', $cleaned)[0];
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
            return (int) str_replace('.', '', $cleaned);
        }

        if (preg_match('/^\d{1,3}(,\d{3})+$/', $cleaned)) {
            return (int) str_replace(',', '', $cleaned);
        }

        return ctype_digit($cleaned) ? (int) $cleaned : $cleaned;
    }

    private function nullableTrim(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim((string) $raw);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Mencegah CSV Formula Injection tanpa mengubah angka/koordinat negatif (misal -8.6212).
     */
    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}