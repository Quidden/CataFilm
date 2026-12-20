<?php

namespace App\Http\Requests\Api;

use App\Models\UserMovieList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserMovieRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(UserMovieList::STATUSES),
            ],
            'rating' => [
                'sometimes',
                'nullable',
                'integer',
                'between:1,10',
            ],
            'watched_at' => [
                'sometimes',
                'nullable',
                'date',
            ],
            'rewatch_count' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}
