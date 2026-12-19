<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserMovieStatsRequest extends FormRequest
{
    public function rules()
    {
        return [
            'genreSortBy' => [
                'sometimes',
                'string',
                Rule::in(['count', 'rating']),
            ],
        ];
    }
}
