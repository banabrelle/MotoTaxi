<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** EF26 / EF27 : note de 1 à 5 et commentaire facultatif. */
class RatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'score'   => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['score' => 'note', 'comment' => 'commentaire'];
    }
}
