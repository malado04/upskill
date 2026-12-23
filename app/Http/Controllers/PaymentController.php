<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Côté élève : la demande de paiement d'un cours payant. */
class PaymentController extends Controller
{
    public function show(Request $request, string $reference): Response|RedirectResponse
    {
        $payment = Payment::where('reference', $reference)->with('course.instructor')->firstOrFail();
        abort_unless($payment->user_id === $request->user()->id, 404);

        if ($payment->status === 'paid') {
            return redirect()->route('learn', $payment->course)->with('success', 'Ce cours est déjà payé.');
        }

        return Inertia::render('Payments/Show', [
            'payment' => [
                'reference' => $payment->reference,
                'status' => $payment->status,
                'amount' => $payment->amountLabel(),
                'when' => $payment->created_at->locale('fr')->translatedFormat('j F Y'),
                'course' => [
                    'title' => $payment->course->title,
                    'slug' => $payment->course->slug,
                    'summary' => $payment->course->summary,
                    'teacher' => $payment->course->instructor?->name,
                ],
            ],
            'contact' => config('lms.contact'),
            'online' => false, // paiement en ligne : à brancher quand le prestataire sera choisi
        ]);
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $payment = Payment::where('reference', $reference)->where('status', 'pending')->firstOrFail();
        abort_unless($payment->user_id === $request->user()->id, 404);
        $payment->update(['status' => 'cancelled']);

        return redirect()->route('courses.show', $payment->course)->with('success', 'Demande de paiement annulée.');
    }
}
