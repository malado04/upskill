<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Modération des avis : l'administrateur masque ou réaffiche un avis (il n'en modifie jamais le texte). */
class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->query('filtre');

        $reviews = Review::with(['user:id,name,email,role', 'course:id,title,slug'])
            ->when($filter === 'plateforme', fn ($q) => $q->whereNull('course_id'))
            ->when($filter === 'cours', fn ($q) => $q->whereNotNull('course_id'))
            ->when($filter === 'masques', fn ($q) => $q->where('is_hidden', true))
            ->when($filter === 'faibles', fn ($q) => $q->where('rating', '<=', 2))
            ->latest()->paginate(20)->withQueryString()
            ->through(fn (Review $r) => [
                ...$r->toPublic(),
                'full_name' => $r->user?->name,
                'email' => $r->user?->email,
                'course' => $r->course ? ['title' => $r->course->title, 'slug' => $r->course->slug] : null,
                'is_hidden' => $r->is_hidden,
            ]);

        return Inertia::render('Admin/Reviews', [
            'reviews' => $reviews,
            'filter' => $filter,
            'summary' => Review::summary(Review::query()),
            'hiddenCount' => Review::where('is_hidden', true)->count(),
        ]);
    }

    public function toggle(Review $review): RedirectResponse
    {
        $review->update(['is_hidden' => ! $review->is_hidden]);

        return back()->with('success', $review->is_hidden ? 'Avis masqué.' : 'Avis de nouveau visible.');
    }
}
