<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CheckoutRequest extends CartRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Simulated payment: we only record which method was "used". No card data is collected.
            'payment_method' => ['required', Rule::in(['card', 'paypal'])],
            // Total the customer saw, so we can warn them if a price changed in the meantime.
            'expected_total_cents' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
