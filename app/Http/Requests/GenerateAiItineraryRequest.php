<?php

namespace App\Http\Requests;

use App\Services\TravelAiService;
use App\Support\CurrencyInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateAiItineraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('budget')) {
            $this->merge([
                'budget' => CurrencyInput::normalize($this->input('budget')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location' => ['nullable', 'string', 'max:120'],
            'days' => ['required', 'integer', 'min:1', 'max:7'],
            'destinations_per_day' => ['nullable', 'integer', 'min:1', 'max:6'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', Rule::in(TravelAiService::VALID_CATEGORIES)],
            'budget' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'start_date' => ['nullable', 'date'],
            'use_favorites' => ['nullable', 'boolean'],
            'preferences' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.required' => 'Jumlah hari perjalanan wajib dipilih.',
            'days.min' => 'Durasi minimal 1 hari.',
            'days.max' => 'Durasi maksimal untuk Trippin Assistant adalah 7 hari.',
            'destinations_per_day.min' => 'Minimal 1 destinasi per hari.',
            'destinations_per_day.max' => 'Maksimal 6 destinasi per hari.',
            'budget.integer' => 'Target anggaran harus berupa angka Rupiah.',
        ];
    }
}
