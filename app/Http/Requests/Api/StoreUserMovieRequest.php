<?php

namespace App\Http\Requests\Api;

use App\Models\UserMovieList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserMovieRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'movie_id' => [
                'required',
                'integer',
                'exists:movies,id',
                Rule::unique('user_movie_lists', 'movie_id')
                    ->where('user_id', $this->user()->id),
            ],
            'status' => [
                'required',
                'string',
                Rule::in(UserMovieList::STATUSES),
            ],
            'rating' => [
                'nullable',
                'integer',
                'between:1,10',
            ],
            'watched_at' => [
                'nullable',
                'date',
            ],
        ];
    }
}
