<?php

namespace App\Http\Requests;

use App\Models\Destination;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:'.Review::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('photos') || $validator->errors()->has('photos.*')) {
                    return;
                }

                $user = $this->user();
                $destination = $this->route('destination');

                if (! $user || ! $destination instanceof Destination) {
                    return;
                }

                $existingReview = Review::query()
                    ->where('user_id', $user->id)
                    ->where('destination_id', $destination->id)
                    ->withCount('photos')
                    ->first();

                if (! $existingReview) {
                    return;
                }

                $removeIds = collect($this->input('remove_photos', []))
                    ->filter(fn ($id): bool => is_numeric($id))
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->all();

                $removedExistingCount = $removeIds === []
                    ? 0
                    : $existingReview->photos()->whereIn('id', $removeIds)->count();

                $keptCount = max(0, $existingReview->photos_count - $removedExistingCount);
                $uploadedFiles = $this->file('photos', []);
                $newCount = is_array($uploadedFiles) ? count($uploadedFiles) : 0;

                if ($keptCount + $newCount > Review::MAX_PHOTOS) {
                    $validator->errors()->add(
                        'photos',
                        'Total foto ulasan maksimal '.Review::MAX_PHOTOS.' foto (termasuk foto yang sudah tersimpan).'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.integer' => 'Rating harus berupa angka 1 sampai 5.',
            'rating.between' => 'Rating harus bernilai antara 1 sampai 5.',
            'comment.max' => 'Komentar ulasan maksimal 1000 karakter.',
            'photos.array' => 'Format unggahan foto tidak valid.',
            'photos.max' => 'Anda hanya dapat mengunggah maksimal '.Review::MAX_PHOTOS.' foto per ulasan.',
            'photos.*.image' => 'Setiap file yang diunggah harus berupa gambar yang valid.',
            'photos.*.mimes' => 'Format foto ulasan harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto ulasan maksimal 2MB.',
        ];
    }
}
