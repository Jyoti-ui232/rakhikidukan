<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderPaymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_status' => [
                'required',
                'string',
                Rule::in([
                    'awaiting_payment',
                    'pending',
                    'paid',
                    'failed',
                    'cancelled',
                    'partially_refunded',
                    'refunded',
                ]),
            ],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
