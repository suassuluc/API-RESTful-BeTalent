<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nível 1: amount obrigatório.
     * Nível 2: products obrigatório (array de { product_id, quantity }).
     * Aceita ambos para flexibilidade.
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'card_number' => ['required', 'string', 'size:16', 'regex:/^\d{16}$/'],
            'cvv' => ['required', 'string', 'size:3', 'regex:/^\d{3}$/'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'products' => ['nullable', 'array'],
            'products.*.product_id' => ['required_with:products', 'integer', Rule::exists('products', 'id')],
            'products.*.quantity' => ['required_with:products', 'integer', 'min:1'],
        ];

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('cardNumber')) {
            $merge['card_number'] = $this->cardNumber;
        }
        if ($this->has('cvv')) {
            $merge['cvv'] = $this->cvv;
        }
        if (count($merge) > 0) {
            $this->merge($merge);
        }
    }

    public function messages(): array
    {
        return [
            'card_number.regex' => 'O número do cartão deve conter 16 dígitos.',
            'cvv.regex' => 'O CVV deve conter 3 dígitos.',
        ];
    }

    /**
     * Valida que ou amount ou products está preenchido (e no caso de products, que não está vazio).
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $amount = $this->input('amount');
            $products = $this->input('products');
            $hasAmount = $amount !== null && $amount !== '' && (int) $amount > 0;
            $hasProducts = is_array($products) && count($products) > 0;
            if (! $hasAmount && ! $hasProducts) {
                $validator->errors()->add('amount', 'Informe o valor (amount) ou a lista de produtos (products).');
            }
            if ($hasAmount && $hasProducts) {
                $validator->errors()->add('amount', 'Informe apenas amount (Nível 1) ou products (Nível 2), não ambos.');
            }
        });
    }
}
