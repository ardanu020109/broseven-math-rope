<?php

namespace App\Http\Requests\Game;

use App\Enums\MathOperation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GameSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'level' => [
                'required', 'integer',
                'min:'.config('broseven.game.min_level', 5),
                'max:'.config('broseven.game.max_level', 100),
            ],
            'operations' => ['required', 'array', 'min:1', 'max:4'],
            'operations.*' => ['string', 'distinct', Rule::in(MathOperation::values())],
            'wrong_answer_penalty' => ['sometimes', 'boolean'],
        ];
    }
}