<?php

namespace App\Http\Requests;

use App\Services\CartPricer;
use Illuminate\Foundation\Http\FormRequest;

/** Cart contents: only offer ids and quantities. Prices are never accepted from the client. */
class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.offer_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartPricer::MAX_QUANTITY],
        ];
    }
}
