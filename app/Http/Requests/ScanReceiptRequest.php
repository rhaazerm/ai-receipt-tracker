<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'receipt_image' => [
                'required_without:sample_key',
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
            'sample_key' => [
                'required_without:receipt_image',
                'nullable',
                'string',
                'in:coffee,grocery,hardware',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receipt_image.required_without' => 'Please upload a receipt image (JPG, PNG, or WEBP) or choose a sample receipt.',
            'receipt_image.mimes' => 'Only JPG, PNG, and WEBP receipt images are supported.',
            'receipt_image.max' => 'Receipt images must be 10 MB or smaller.',
        ];
    }
}
