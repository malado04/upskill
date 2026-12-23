<?php

namespace App\Http\Controllers;

use App\Models\TutoringRequest;
use App\Models\User;
use App\Notifications\LmsAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TutoringController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Tutoring/Show', [
            'classes' => TutoringRequest::CLASSES,
            'subjects' => TutoringRequest::SUBJECTS,
            'offers' => TutoringRequest::OFFERS,
            'formats' => TutoringRequest::FORMATS,
            'prefill' => $user ? [
                'contact_name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'children' => $user->role === User::ROLE_PARENT ? $user->children()->pluck('name') : [],
            ] : null,
            'sent' => session('tutoring_reference'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Champ piège invisible : les robots le remplissent, pas les personnes.
        if (filled($request->input('website'))) {
            return back();
        }

        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9 ().-]{7,}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'child_name' => ['required', 'string', 'max:120'],
            'school_class' => ['required', Rule::in(TutoringRequest::CLASSES)],
            'school' => ['nullable', 'string', 'max:160'],
            'subjects' => ['required', 'array', 'min:1', 'max:8'],
            'subjects.*' => [Rule::in(TutoringRequest::SUBJECTS)],
            'offer' => ['required', Rule::in(array_keys(TutoringRequest::OFFERS))],
            'format' => ['required', Rule::in(array_keys(TutoringRequest::FORMATS))],
            'availability' => ['nullable', 'string', 'max:300'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], ['phone.regex' => 'Indiquez un numéro de téléphone valide.']);

        $tutoring = TutoringRequest::create([...$data, 'user_id' => $request->user()?->id]);

        $admins = User::where('role', User::ROLE_ADMIN)->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LmsAlert('soutien', "Soutien scolaire : nouvelle demande {$tutoring->reference}",
                "{$tutoring->contact_name} demande « ".TutoringRequest::OFFERS[$tutoring->offer]." » en {$tutoring->school_class} (".implode(', ', $tutoring->subjects).').',
                route('admin.tutoring.index')));
        }

        return redirect()->route('tutoring.show')->with('tutoring_reference', $tutoring->reference)
            ->with('success', "Demande envoyée. Nous vous appelons ou vous écrivons sur WhatsApp pour l’évaluation. Référence : {$tutoring->reference}.");
    }
}
