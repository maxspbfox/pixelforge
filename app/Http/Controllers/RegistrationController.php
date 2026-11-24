<?php

namespace App\Http\Controllers;

use App\Http\Requests\SignUpRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RegistrationController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/SignUp');
    }

    public function store(SignUpRequest $request)
    {
        $user = User::create($request->validated());

        Auth::login($user);

        Inertia::flash('success', 'Your account has been created.');

        return to_route('images.create');
    }
}
