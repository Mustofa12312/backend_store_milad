<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentMethod;
use App\Enums\PaymentMethod;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer.name' => ['required', 'string', 'min:2', 'max:120'],
            'customer.phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValidIndonesianWhatsApp((string) $value)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan format Indonesia, contoh: 081234567890.');
                    }
                },
            ],
            'customer.email' => ['nullable', 'email:rfc', 'max:150'],
            'fulfillment_method' => ['required', Rule::enum(FulfillmentMethod::class)],
            'shipping_address' => [
                Rule::requiredIf(fn () => $this->input('fulfillment_method') === FulfillmentMethod::SHIPPING->value),
                'nullable',
                'string',
                'min:10',
                'max:500',
            ],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer.name.required' => 'Nama lengkap wajib diisi.',
            'customer.phone.required' => 'Nomor WhatsApp wajib diisi.',
            'customer.email.email' => 'Format alamat email tidak valid.',
            'fulfillment_method.required' => 'Metode pengambilan wajib dipilih.',
            'shipping_address.required' => 'Alamat pengiriman lengkap wajib diisi jika memilih pengiriman.',
            'shipping_address.min' => 'Alamat pengiriman terlalu singkat, cantumkan jalan, kecamatan, kota, dan kode pos.',
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
            'items.*.quantity.min' => 'Jumlah minimal produk adalah 1.',
        ];
    }
}
