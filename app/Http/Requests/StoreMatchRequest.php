<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $expectedCount = $this->input('match_type') === 'double' ? 2 : 1;

        $this->merge([
            'team_a_players' => array_slice((array) $this->input('team_a_players', []), 0, $expectedCount),
            'team_b_players' => array_slice((array) $this->input('team_b_players', []), 0, $expectedCount),
            'first_server_side' => $this->input('first_server_side', 'A'),
        ]);
    }

    public function rules(): array
    {
        $expectedCount = $this->input('match_type') === 'double' ? 2 : 1;

        return [
            'system' => ['required', 'in:rally_point,classic'],
            'match_type' => ['required', 'in:single,double'],
            'team_a_name' => ['nullable', 'string', 'max:100'],
            'team_b_name' => ['nullable', 'string', 'max:100'],
            'first_server_side' => ['required', 'in:A,B'],
            'team_a_players' => ['required', 'array', "size:{$expectedCount}"],
            'team_a_players.*' => ['required', 'string', 'max:80'],
            'team_b_players' => ['required', 'array', "size:{$expectedCount}"],
            'team_b_players.*' => ['required', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'team_a_players.*.required' => 'Nama pemain Tim A wajib diisi.',
            'team_b_players.*.required' => 'Nama pemain Tim B wajib diisi.',
        ];
    }
}
