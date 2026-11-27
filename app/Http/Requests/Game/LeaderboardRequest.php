<?php

namespace App\Http\Requests\Game;

use App\Services\LeaderboardService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaderboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sort' => ['nullable', Rule::in(LeaderboardService::SORTS)],
            'limit' => ['nullable', 'integer', 'min:3', 'max:50'],
        ];
    }
}