<?php

namespace App\Http\Controllers;

use App\Http\Requests\SignInReqest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SessionController extends Controller
{

    public function create()
    {
        return Inertia::render('Auth/SignIn');
    }

    public function store(SignInReqest $request)
    {
        if (! Auth::attempt($request->validated())) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('images.create'));
    }
    public function destroy()
    {
        Auth::logout();

        request()->session()->invalidate();

        request()->session()->regenerateToken();

        return to_route('login');
    }
}
