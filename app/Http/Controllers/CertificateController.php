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
            ],
        ]);
    }
}
