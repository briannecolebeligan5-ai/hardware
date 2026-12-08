<?php

namespace App\Http\Requests;

use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class LoginRequest extends FortifyLoginRequest
{
    public function rules()
    {
        return [
            Fortify::username() => 'required|string',
            'password' => 'required|string',
        ];
    }

    public function messages()
    {
        return [
            Fortify::username() . '.required' => 'Please fill in all fields',
            'password.required' => 'Please fill in all fields',
        ];
    }
}
