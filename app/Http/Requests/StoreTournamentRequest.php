<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isDouble = $this->input('match_type') === 'double';

        $participants = array_values(array_filter(
            (array) $this->input('participants', []),
            fn ($item) => is_array($item) && filled($item['player_one'] ?? null)
        ));

        if (! $isDouble) {
            $participants = array_map(function (array $item): array {
                $item['name'] = null;
                $item['player_two'] = null;

                return $item;
            }, $participants);
        }

        $this->merge([
            'participants' => $participants,
            'shuffle' => $this->boolean('shuffle'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'format' => ['required', 'in:competition,knockout'],
            'scoring_system' => ['required', 'in:rally_point,classic'],
            'match_type' => ['required', 'in:single,double'],
            'shuffle' => ['boolean'],
            'participants' => ['required', 'array', 'min:2', 'max:16'],
            'participants.*.name' => ['nullable', 'string', 'max:100'],
            'participants.*.player_one' => ['required', 'string', 'max:80'],
            'participants.*.player_two' => ['required_if:match_type,double', 'nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama turnamen wajib diisi.',
            'participants.min' => 'Minimal harus ada 2 peserta/tim.',
            'participants.max' => 'Maksimal 16 peserta/tim.',
            'participants.*.player_one.required' => 'Nama pemain 1 untuk setiap peserta wajib diisi.',
            'participants.*.player_two.required_if' => 'Nama pemain 2 wajib diisi untuk pertandingan ganda.',
        ];
    }
}
