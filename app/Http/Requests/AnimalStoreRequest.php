<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnimalStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:sapi,kambing'],
            'weight' => ['required', 'numeric', 'min:1'],
            'price' => ['required', 'numeric', 'min:1'],
            'supplier' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'slaughter_type' => ['required', 'in:onsite,penjagalan'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'vendor_cost' => ['nullable', 'numeric', 'min:0'],
            'pickup_schedule' => ['nullable', 'date'],
            'status' => ['nullable', 'in:available,assigned,slaughtered,distributed'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $animal = $this->route('animal');
            if ($animal instanceof \App\Models\Animal && $this->input('type') === 'kambing') {
                if ($animal->participants()->count() > 1) {
                    $validator->errors()->add(
                        'type',
                        'Hewan dengan lebih dari 1 peserta tidak dapat diubah menjadi kambing (kapasitas 1 peserta).'
                    );
                }
            }
        });
    }
}
