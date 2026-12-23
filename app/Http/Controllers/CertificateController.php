<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CertificateController extends Controller
{
    public function show(Request $request, Certificate $certificate): Response
    {
        abort_unless($certificate->user_id === $request->user()->id || $request->user()->canManageCourse($certificate->course), 403);

        $certificate->load(['user', 'course.instructor']);

        return Inertia::render('Certificate', [
            'certificate' => [
                'code' => $certificate->code,
                'name' => $certificate->user->name,
                'course' => $certificate->course->title,
                'instructor' => $certificate->course->instructor?->name,
                'issued_at' => $certificate->issued_at->locale('fr')->translatedFormat('j F Y'),
                'verify_url' => route('certificates.verify', $certificate->code),
            ],
        ]);
    }

    /**
     * Vérification publique : un employeur ou une école entre le code imprimé sur le certificat.
     * On ne montre que le nom, le cours et la date, rien d'autre sur la personne.
     */
    public function verify(Request $request, ?string $code = null): Response
    {
        $code = strtoupper(trim((string) ($code ?? $request->query('code', ''))));
        $certificate = $code !== '' ? Certificate::where('code', $code)->with(['user:id,name', 'course:id,title,instructor_id', 'course.instructor:id,name'])->first() : null;

        return Inertia::render('CertificateVerify', [
            'code' => $code,
            'result' => $certificate ? [
                'valid' => true,
                'name' => $certificate->user->name,
                'course' => $certificate->course->title,
                'instructor' => $certificate->course->instructor?->name,
                'issued_at' => $certificate->issued_at->locale('fr')->translatedFormat('j F Y'),
            ] : ($code !== '' ? ['valid' => false] : null),
        ]);
    }
}
