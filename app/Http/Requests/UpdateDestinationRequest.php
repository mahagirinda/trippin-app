<?php

namespace App\Http\Requests;

use App\Support\CurrencyInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDestinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('price_estimate')) {
            $this->merge([
                'price_estimate' => CurrencyInput::normalize($this->input('price_estimate')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:pantai,gunung,budaya,kuliner,lainnya'],
            'description' => ['required', 'string'],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'price_estimate' => ['nullable', 'integer', 'min:0'],
            'opening_hours' => ['nullable', 'string', 'max:255'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ];
    }
}
