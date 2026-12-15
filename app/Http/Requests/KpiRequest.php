<?php

namespace App\Http\Requests;

use App\Models\Kpi;
use Illuminate\Foundation\Http\FormRequest;

class KpiRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['ltifr', 'ltisr'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => str_replace(',', '.', $this->input($key))]);
            }
        }
    }

    public function rules(): array
    {
        $rules = ['versi' => ['required', 'integer', 'min:0']];
        $jumlah = ['present', 'nullable', 'regex:/^[0-9]{1,9}$/D'];

        foreach (Kpi::INDIKATOR as $key => $def) {
            $rules[$key] = in_array($key, ['ltifr', 'ltisr'], true)
                ? ['present', 'nullable', 'regex:/^[0-9]{1,9}(\.[0-9]{1,6})?$/D']
                : $jumlah;

            if ($def[4] === null) {
                $rules['target_'.$key] = $jumlah;
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'present' => 'Kolom :attribute tidak terkirim. Muat ulang formulir.',
            'regex' => 'Kolom :attribute harus bilangan bulat positif hingga 9 digit.',
            'ltifr.regex' => 'LTIFR harus positif dengan maksimal 6 angka desimal.',
            'ltisr.regex' => 'LTISR harus positif dengan maksimal 6 angka desimal.',
        ];
    }

    public function angka(): array
    {
        return collect($this->safe()->except('versi'))
            ->map(fn ($n) => $n === null ? null : $n + 0)
            ->all();
    }
}
