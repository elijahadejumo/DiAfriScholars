<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Scholars\Enums\TieBasis;
use Modules\Scholars\Enums\Track;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;

/** Validates a scholar record before it is published or updated. */
class RecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rows = fn (string $key, string $required) => collect($this->input($key, []))
            ->filter(fn ($r) => is_array($r) && filled($r[$required] ?? null))->values()->all();

        $this->merge([
            'fields' => Disciplines::splitFields((string) $this->input('fields_text')),
            'evidence' => $rows('evidence', 'url'),
            'education' => $rows('education', 'institution'),
            'tie_countries' => array_values(array_filter((array) $this->input('tie_countries', []))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'orcid' => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'openalex' => ['nullable', 'regex:/^A\d{4,12}$/'],
            'track' => ['required', Rule::enum(Track::class)],
            'rank' => ['required', 'string', 'max:200'],
            'organization' => ['required', 'string', 'max:200'],
            'organization_ror' => ['nullable', 'url'],
            'country' => ['required', Rule::in(array_keys(Countries::all()))],
            'unit' => ['nullable', 'string', 'max:200'],
            'tie_countries' => ['required', 'array', 'min:1'],
            'tie_countries.*' => [Rule::in(Countries::AFRICA)],
            'tie_basis' => ['required', 'array', 'min:1'],
            'tie_basis.*' => [Rule::enum(TieBasis::class)],
            'fields' => ['array', 'max:5'],
            'homepage' => ['nullable', 'url:http,https'],
            // Photos are linked, never stored. HTTPS only, so pages never show mixed content.
            'photo_url' => ['nullable', 'url:https', 'max:2048'],
            'photo_source' => ['nullable', 'url:http,https', 'max:2048'],
            // A photo file chosen by an admin on the add or edit page. Re-encoded before it is stored.
            'photo_file' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'use_upload' => ['nullable', 'boolean'],
            'remove_upload' => ['nullable', 'boolean'],
            'education' => ['array'],
            'education.*.degree' => ['nullable', 'string', 'max:120'],
            'education.*.institution' => ['required', 'string', 'max:200'],
            'education.*.country' => ['nullable', Rule::in(array_keys(Countries::all()))],
            'education.*.year' => ['nullable', 'integer', 'between:1900,2100'],
            'evidence' => ['required', 'array', 'min:2'],
            'evidence.*.url' => ['required', 'url:http,https', 'max:2048'],
            'evidence.*.supports' => ['required', Rule::in(['current role', 'african tie', 'education'])],
            'evidence.*.quote' => ['nullable', 'string', 'max:300'],
            'evidence.*.retrieved' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo_url.url' => 'The photo must be an https:// image address.',
            'photo_file.mimes' => 'The photo must be a JPEG, PNG or WebP image.',
            'photo_file.max' => 'The photo must be smaller than 5 MB.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $supports = collect($this->input('evidence', []))->pluck('supports');
            if (! $supports->contains('current role')) {
                $v->errors()->add('evidence', 'Add at least one source for the current role.');
            }
            if (! $supports->contains('african tie') && ! $supports->contains('education')) {
                $v->errors()->add('evidence', 'Add at least one source for the African tie.');
            }
            if (Countries::isAfrican($this->input('country')) && $this->input('track') !== Track::Legacy->value) {
                $v->errors()->add('country', 'The current role must be outside Africa.');
            }
        }];
    }
}
