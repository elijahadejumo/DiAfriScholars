<?php

namespace Modules\Contributions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Scholars\Enums\TieBasis;
use Modules\Scholars\Support\Countries;

/** A signed-in researcher adding themselves: a found record, a stated tie, or both. */
class JoinRequest extends FormRequest
{
    /** Only someone signed in with LinkedIn or ORCID can join. */
    public function authorize(): bool
    {
        return $this->session()->has('join.linkedin') || $this->session()->has('connect.orcid');
    }

    public function rules(): array
    {
        $records = collect($this->session()->get('join.records.list', []))->pluck('key')->all();

        return [
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'record' => ['nullable', 'string', Rule::in($records)],

            'tie_institution' => ['nullable', 'string', 'max:200'],
            'tie_country' => ['nullable', Rule::in(Countries::AFRICA)],
            'tie_basis' => ['required_with:tie_country', 'nullable', Rule::in([TieBasis::Education->value, TieBasis::BirthOrUpbringing->value, TieBasis::AffiliationHistory->value])],
            'tie_url' => ['nullable', 'url:http,https', 'max:2048'],

            'organization' => ['required', 'string', 'max:200'],
            'role' => ['required', 'string', 'max:160'],
            'country' => ['required', Rule::in(array_keys(Countries::all()))],
            'role_url' => ['nullable', 'url:http,https', 'max:2048'],

            'fields' => ['nullable', 'string', 'max:300'],
            'use_photo' => ['nullable', 'boolean'],
            'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:min_width=120,min_height=120,max_width=8000,max_height=8000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'record.in' => 'That record is no longer available. Please choose again.',
            'tie_basis.required_with' => 'Tell us how you are connected to this country.',
            'organization.required' => 'Where do you study or work now?',
            'role.required' => 'What is your position, for example PhD student?',
            'country.required' => 'Choose the country where you work or study now.',
            'photo_file.mimes' => 'Upload a JPG, PNG or WebP image.',
            'photo_file.max' => 'The photo must be 5 MB or smaller.',
            'photo_file.dimensions' => 'The photo must be at least 120 pixels wide and tall.',
            'confirm.accepted' => 'Please confirm that the details are about you and correct.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $record = collect($this->session()->get('join.records.list', []))->firstWhere('key', $this->input('record'));
            if (empty($record['ties']) && ! $this->filled('tie_country')) {
                $v->errors()->add('tie_country', 'Choose the record that is yours, or tell us where in Africa you studied, grew up or worked.');
            }
            if (Countries::isAfrican($this->input('country'))) {
                $v->errors()->add('country', 'The directory lists researchers working outside Africa.');
            }
        }];
    }
}
