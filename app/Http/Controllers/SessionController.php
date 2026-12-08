<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\InstitutionalAccess\InstitutionalEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class SessionController extends Controller
{
    public function store(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|string|max:255', 'password' => 'required|string|max:255']);
        $credentials['email'] = InstitutionalEmail::normalize($credentials['email']);
        if (! InstitutionalEmail::allows($credentials['email'])
            || ! Auth::guard('web')->attemptWhen($credentials, fn (User $user) => $user->hasInstitutionalAccess())) {
            throw ValidationException::withMessages(['email' => 'Credenciales inválidas.']);
        }

        $request->session()->regenerate();

        return $request->expectsJson() ? response()->noContent() : redirect()->route('academic.assignments');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->noContent() : redirect()->route('login');
    }
}
