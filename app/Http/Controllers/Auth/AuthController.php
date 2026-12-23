<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->homeRoute());
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register', [
            'educationLevels' => \App\Models\EducationLevel::ordered(),
            'goalTypes' => User::GOAL_TYPES,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(\App\Models\Setting::get('registration_open', '1') === '1', 403, 'Les inscriptions sont fermées pour le moment.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'account' => ['required', 'in:student,parent'],
            'education_level_id' => ['nullable', 'exists:education_levels,id'],
            'goal_type' => ['nullable', 'in:'.implode(',', array_keys(User::GOAL_TYPES))],
            'goal' => ['nullable', 'string', 'max:160'],
            'whatsapp_opt_in' => ['boolean'],
        ]);
        if (filled($data['phone'] ?? null) && ! \App\Support\WhatsApp::normalize($data['phone'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Numéro invalide. Exemple : 77 123 45 67 ou +221 77 123 45 67.']);
        }
        $data['whatsapp_opt_in'] = ! empty($data['whatsapp_opt_in']) && filled($data['phone'] ?? null);
        $data['whatsapp_opt_in_at'] = $data['whatsapp_opt_in'] ? now() : null;

        $role = $data['account'] === 'parent' ? User::ROLE_PARENT : User::ROLE_STUDENT;
        unset($data['account']);
        if ($role === User::ROLE_PARENT) {
            $data = collect($data)->except(['education_level_id', 'goal_type', 'goal'])->all();
        }

        $user = User::create([...$data, 'role' => $role]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->homeRoute())->with('success', 'Bienvenue sur LMS Pikine Nord !');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
