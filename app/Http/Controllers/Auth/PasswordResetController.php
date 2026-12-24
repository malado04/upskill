<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Mot de passe oublié » : un lien valable 60 minutes est envoyé par e-mail,
 * la personne choisit un nouveau mot de passe.
 */
class PasswordResetController extends Controller
{
    public function request(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink(['email' => mb_strtolower(trim($request->input('email')))]);

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Un lien vient d’être envoyé. Patientez une minute avant d’en demander un autre.']);
        }

        // Même réponse que l'adresse existe ou non : on ne révèle pas qui a un compte.
        return back()->with('success', 'Si un compte existe avec cette adresse, un lien pour choisir un nouveau mot de passe vient d’y être envoyé. Il est valable 60 minutes.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            [...$request->only('password', 'password_confirmation', 'token'), 'email' => mb_strtolower(trim($request->input('email')))],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ce lien n’est plus valable ou l’adresse ne correspond pas. Demandez un nouveau lien.']);
        }

        return redirect()->route('login')->with('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }
}
