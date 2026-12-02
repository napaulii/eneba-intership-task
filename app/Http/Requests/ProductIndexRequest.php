<?php

namespace App\Http\Requests;

use App\Enums\Platform;
use App\Enums\Region;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
{
    public const SORTS = ['relevance', 'price_asc', 'price_desc', 'name_asc', 'name_desc'];

    public function authorize(): bool
    {
        return true;
    }

    /** Allow both ?platform=Steam and ?platform[]=Steam&platform[]=Xbox. */
    protected function prepareForValidation(): void
    {
        foreach (['platform', 'region'] as $key) {
            if ($this->has($key) && is_string($this->input($key))) {
                $this->merge([$key => array_filter(explode(',', $this->input($key)))]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'array', 'max:10'],
            'platform.*' => ['string', Rule::in(Platform::values())],
            'region' => ['nullable', 'array', 'max:10'],
            'region.*' => ['string', Rule::in(Region::values())],
            // Prices are given in euros (e.g. 19.99) and converted to cents on the server.
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ];
    }
}
