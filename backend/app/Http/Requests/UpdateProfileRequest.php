<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'main_exam' => ['sometimes', 'string', 'max:50'],
            'track' => ['sometimes', Rule::in(User::TRACKS)],
            'admission' => ['sometimes', 'nullable', 'array:group,hsc_year,targets'],
            'admission.group' => ['required_with:admission', Rule::in(User::HSC_GROUPS)],
            'admission.hsc_year' => ['nullable', 'integer', 'between:2020,2035'],
            'admission.targets' => ['nullable', 'array', 'max:20'],
            'admission.targets.*' => ['distinct', 'string', Rule::exists('admission_institutions', 'code')],
        ];
    }
}
