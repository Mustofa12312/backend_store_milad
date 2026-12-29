<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValidIndonesianWhatsApp((string) $value)) {
                        $fail('Format nomor WhatsApp tidak valid.');
                    }
                },
            ],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:300'],
            'proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Nomor WhatsApp wajib diisi untuk verifikasi.',
            'proof.required' => 'File bukti pembayaran wajib diunggah.',
            'proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, WebP, atau PDF.',
            'proof.max' => 'Ukuran maksimal bukti pembayaran adalah 5 MB.',
        ];
    }
}
