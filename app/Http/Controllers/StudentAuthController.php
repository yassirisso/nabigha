<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StudentAuthController extends Controller
{
    public function showRegister()
    {
        return view('student.auth', [
            'register' => true,
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->role = 'student';

        $user->save();

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('curriculum.home');
    }

    public function showLogin()
    {
        return view('student.auth', [
            'register' => false,
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attemptWhen(
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
            ],
            fn(User $user) => in_array(
                $user->role,
                ['student', 'parent', 'teacher'],
                true
            )
        )) {

            $request->session()->regenerate();

            return match ($request->user()->role) {
                'teacher' => redirect('/teacher'),
                'parent' => redirect()->route('parent.dashboard'),
                'student' => redirect()->intended(route('student.dashboard')),
            };
        }

        return back()->withErrors([
            'email' => 'Identifiants incorrects.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('curriculum.home');
    }
}
