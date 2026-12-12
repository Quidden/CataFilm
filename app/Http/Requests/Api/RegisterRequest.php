<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'username' => ['bail', 'required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'email', 'string', 'max:255', 'unique:users,email',],
            'password' => ['bail', 'required', 'string', 'min:8'],
            'password_confirmation' => ['bail', 'required', 'string'],
        ];
    }
}
