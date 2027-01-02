<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class RejectProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unexpectedKeys = array_diff($this->keys(), ['rejection_reason', '_token', '_method']);

            if ($unexpectedKeys !== []) {
                $validator->errors()->add('request', 'Request penolakan tidak menerima field tambahan.');
            }
        });
    }
}
