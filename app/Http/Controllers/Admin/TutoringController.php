<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TutoringRequest;
use App\Models\User;
use App\Notifications\LmsAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Suivi des demandes de soutien scolaire.
 * L'administrateur voit tout et attribue un maître ; le maître voit les demandes qui lui sont confiées.
 */
class TutoringController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = $request->query('statut');

        $requests = TutoringRequest::with('tutor:id,name')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('tutor_id', $user->id))
            ->when($status && isset(TutoringRequest::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->orderByRaw("case status when 'nouvelle' then 0 when 'evaluation' then 1 when 'en_cours' then 2 else 3 end")
            ->latest()->paginate(20)->withQueryString()
            ->through(fn (TutoringRequest $r) => $r->toStaff());

        $counts = TutoringRequest::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('tutor_id', $user->id))
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return Inertia::render('Admin/Tutoring', [
            'requests' => $requests,
            'counts' => $counts,
            'statuses' => TutoringRequest::STATUSES,
            'status' => $status,
            'tutors' => $user->isAdmin()
                ? User::whereIn('role', [User::ROLE_INSTRUCTOR, User::ROLE_ADMIN])->orderBy('name')->get(['id', 'name'])
                : [],
        ]);
    }

    public function update(Request $request, TutoringRequest $tutoring): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $tutoring->tutor_id === $user->id, 403);

        $rules = [
            'status' => ['required', Rule::in(array_keys(TutoringRequest::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
        if ($user->isAdmin()) {
            $rules['tutor_id'] = ['nullable', Rule::exists('users', 'id')->whereIn('role', [User::ROLE_INSTRUCTOR, User::ROLE_ADMIN])];
        }
        $data = $request->validate($rules);

        $before = $tutoring->only(['status', 'tutor_id']);
        $tutoring->update($data);

        if ($tutoring->tutor_id && $tutoring->tutor_id !== $before['tutor_id'] && $tutoring->tutor_id !== $user->id) {
            $tutoring->tutor->notify(new LmsAlert('soutien', "Soutien scolaire : un élève vous est confié",
                "{$tutoring->child_name} ({$tutoring->school_class}) : ".implode(', ', $tutoring->subjects).'. Contactez la famille pour commencer.',
                route('admin.tutoring.index')));
        }
        if ($tutoring->user && ($tutoring->status !== $before['status'] || $tutoring->tutor_id !== $before['tutor_id'])) {
            $tutoring->user->notify(new LmsAlert('soutien', "Soutien scolaire de {$tutoring->child_name} : ".TutoringRequest::STATUSES[$tutoring->status],
                'Votre demande '.$tutoring->reference.' est passée à « '.TutoringRequest::STATUSES[$tutoring->status].' »'
                .($tutoring->tutor ? ", avec {$tutoring->tutor->name}." : '.'),
                route('parent.dashboard')));
        }

        return back()->with('success', 'Demande mise à jour.');
    }
}
