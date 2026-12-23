<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Revenus et paiements : l'administration confirme les paiements reçus au centre
 * (espèces, Wave, Orange Money sur le téléphone de la mairie…) et ouvre le cours.
 */
class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('statut', 'pending');

        $payments = Payment::with(['user:id,name,email,phone', 'course:id,title,slug', 'confirmer:id,name'])
            ->when(in_array($status, array_keys(Payment::STATUSES), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('reference', 'like', '%'.strtoupper($search).'%')
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->latest('id')->paginate(30)->withQueryString()
            ->through(fn (Payment $p) => [
                'id' => $p->id,
                'reference' => $p->reference,
                'status' => $p->status,
                'status_label' => Payment::STATUSES[$p->status] ?? $p->status,
                'amount' => $p->amountLabel(),
                'method' => Payment::METHODS[$p->method] ?? null,
                'note' => $p->note,
                'user' => ['name' => $p->user->name, 'email' => $p->user->email, 'phone' => $p->user->phone],
                'course' => $p->course->title,
                'when' => $p->created_at->locale('fr')->translatedFormat('j M Y'),
                'paid' => $p->paid_at?->locale('fr')->translatedFormat('j M Y à H\hi'),
                'confirmer' => $p->confirmer?->name,
            ]);

        $paid = Payment::where('status', 'paid');

        return Inertia::render('Admin/Payments', [
            'payments' => $payments,
            'filters' => ['q' => $search, 'statut' => $status],
            'stats' => [
                'month' => number_format((clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'), 0, ',', ' ').' FCFA',
                'total' => number_format((clone $paid)->sum('amount'), 0, ',', ' ').' FCFA',
                'pending' => Payment::where('status', 'pending')->count(),
            ],
            'methods' => Payment::METHODS,
            'paidCourses' => Course::where('price', '>', 0)->orderBy('title')->get(['id', 'title', 'price'])
                ->map(fn ($c) => ['id' => $c->id, 'title' => $c->title.' ('.$c->priceLabel().')']),
        ]);
    }

    public function confirm(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->status === 'pending', 422);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'provider_reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $payment->markPaid($request->user(), $data['method'], $data['note'] ?? null, $data['provider_reference'] ?? null);

        return back()->with('success', "Paiement {$payment->reference} confirmé : {$payment->user->name} a accès au cours.");
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->status === 'pending', 422);
        $payment->update(['status' => 'cancelled', 'confirmed_by' => $request->user()->id]);

        return back()->with('success', "Demande {$payment->reference} annulée.");
    }

    /** Débloquer directement un cours pour une personne (paiement reçu, bourse, accès offert). */
    public function grant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'course_id' => ['required', 'exists:courses,id'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'amount' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Aucun compte avec cette adresse. La personne doit d’abord créer son compte.']);
        }
        $course = Course::findOrFail($data['course_id']);
        if ($course->isPaidBy($user) && $course->isPaid()) {
            throw ValidationException::withMessages(['email' => "{$user->name} a déjà payé ce cours."]);
        }

        $payment = $course->pendingPaymentFor($user);
        $payment->update(['amount' => $data['method'] === 'gratuit' ? 0 : ($data['amount'] ?? $course->price)]);
        $payment->markPaid($request->user(), $data['method'], $data['note'] ?? null);

        return back()->with('success', "Cours « {$course->title} » ouvert pour {$user->name} (référence {$payment->reference}).");
    }
}
