<?php

namespace Modules\Contributions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Scholars\Enums\TieBasis;
use Modules\Scholars\Support\Countries;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $adding = $this->input('kind', 'add') === 'add';

        return [
            'kind' => ['required', Rule::in(['add', 'update', 'remove'])],
            'scholar' => [Rule::requiredIf(! $adding), 'nullable', 'string', Rule::exists('scholars', 'slug')->where('status', 'published')],
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'is_self' => ['required', 'boolean'],

            'role_url' => [Rule::requiredIf($adding), 'nullable', 'url:http,https', 'max:2048'],
            'organization' => [Rule::requiredIf($adding), 'nullable', 'string', 'max:200'],
            'role' => ['nullable', 'string', 'max:160'],
            'country' => [Rule::requiredIf($adding), 'nullable', Rule::in(array_keys(Countries::all()))],

            'tie_url' => [Rule::requiredIf($adding), 'nullable', 'url:http,https', 'max:2048'],
            'tie_country' => [Rule::requiredIf($adding), 'nullable', Rule::in(Countries::AFRICA)],
            'tie_basis' => [Rule::requiredIf($adding), 'nullable', Rule::in(array_map(fn ($b) => $b->value, TieBasis::cases()))],

            'orcid' => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'openalex' => ['nullable', 'regex:/^A\d{4,12}$/'],
            'fields' => ['nullable', 'string', 'max:300'],
            'photo_url' => ['nullable', 'url:https', 'max:2048'],
            'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:min_width=120,min_height=120,max_width=8000,max_height=8000'],
            // Only needed when a photo is given ("accepted" would also fire on an empty field).
            'photo_consent' => ['required_with:photo_file,photo_url', 'nullable', 'in:1,on,yes,true'],
            'notes' => [Rule::requiredIf(! $adding), 'nullable', 'string', 'max:3000'],

            // Spam traps: a hidden field people never fill, and a minimum time on the page.
            'website' => ['prohibited'],
            'started' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_url.required' => 'Add a public link that shows their current role, such as a university staff page.',
            'tie_url.required' => 'Add a public link that shows their tie to an African country, such as a CV or bio.',
            'country.required' => 'Choose the country where they work now.',
            'tie_country.required' => 'Choose the African country they are connected to.',
            'tie_basis.required' => 'Tell us what the link shows about the African tie.',
            'scholar.required' => 'Choose the profile this is about.',
            'notes.required' => 'Tell us what should change, or why the profile should be removed.',
            'orcid.regex' => 'An ORCID iD looks like 0000-0002-1825-0097.',
            'photo_url.url' => 'Use the full https:// address of the image.',
            'photo_file.mimes' => 'Upload a JPG, PNG or WebP image.',
            'photo_file.mimetypes' => 'Upload a JPG, PNG or WebP image.',
            'photo_file.max' => 'The photo must be 5 MB or smaller.',
            'photo_file.dimensions' => 'The photo must be at least 120 pixels wide and tall.',
            'photo_consent.required_with' => 'Please confirm you have the right to share this photo.',
            'photo_consent.in' => 'Please confirm you have the right to share this photo.',
            'website.prohibited' => 'Something went wrong. Please try again.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->input('kind', 'add') === 'add' && Countries::isAfrican($this->input('country'))) {
                $v->errors()->add('country', 'The directory lists researchers working outside Africa.');
            }
            // Humans take more than a few seconds to fill the form in.
            if ((int) $this->input('started') > now()->subSeconds(4)->timestamp) {
                $v->errors()->add('name', 'Please take a moment to check the details, then submit again.');
            }
        }];
    }
}
