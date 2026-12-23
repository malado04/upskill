<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /** Page publique des avis sur la plateforme. */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Reviews/Index', [
            'summary' => Review::summary(Review::query()->site()),
            'reviews' => Review::site()->visible()->with('user:id,name,role')->latest()->paginate(12)->through(fn (Review $r) => $r->toPublic()),
            'mine' => $user ? Review::site()->where('user_id', $user->id)->first()?->only(['rating', 'body', 'is_hidden']) : null,
        ]);
    }

    /** Avis sur la plateforme : toute personne connectée, un avis chacun (modifiable). */
    public function storeSite(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Review::updateOrCreate(['user_id' => $request->user()->id, 'course_id' => null], $data);

        return back()->with('success', 'Merci pour votre avis !');
    }

    /** Avis sur un cours : seulement les élèves inscrits, un avis chacun (modifiable). */
    public function storeCourse(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->enrollments()->where('course_id', $course->id)->exists(), 403, 'Seuls les élèves inscrits à ce cours peuvent donner leur avis.');
        $data = $this->validated($request);
        Review::updateOrCreate(['user_id' => $request->user()->id, 'course_id' => $course->id], $data);

        return back()->with('success', 'Merci pour votre avis !');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id === $request->user()->id, 403);
        $review->delete();

        return back()->with('success', 'Avis supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:1500'],
        ], ['rating.required' => 'Choisissez une note de 1 à 5 étoiles.']);
    }
}
