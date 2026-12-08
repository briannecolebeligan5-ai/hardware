<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ValidateLoginFields
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->isMethod('POST') && $request->is('login')) {
            $email = trim((string) $request->input('email'));
            $password = (string) $request->input('password');

            if ($email === '' || $password === '') {
                throw ValidationException::withMessages([
                    'email' => ['Please fill in all fields'],
                ]);
            }
        }

        return $next($request);
    }
}
