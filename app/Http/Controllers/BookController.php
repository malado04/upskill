<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\EducationLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bibliothèque de livres numériques. */
class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $books = Book::published()->with(['category', 'level', 'course'])
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('author', 'like', "%{$q}%")))
            ->when($request->query('categorie'), fn ($b, $slug) => $b->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('niveau'), fn ($b, $slug) => $b->whereHas('level', fn ($l) => $l->where('slug', $slug)))
            ->orderBy('title')->paginate(24)->withQueryString()
            ->through(fn (Book $b) => $b->toCard());

        return Inertia::render('Books/Index', [
            'books' => $books,
            'filters' => ['q' => $q, 'categorie' => $request->query('categorie'), 'niveau' => $request->query('niveau')],
            'categories' => Category::whereIn('id', Book::published()->select('category_id'))->orderBy('name')->get(['name', 'slug']),
            'levels' => EducationLevel::whereIn('id', Book::published()->select('education_level_id'))->orderBy('position')->get(['name', 'slug']),
        ]);
    }

    public function show(Request $request, Book $book): Response
    {
        abort_unless($book->is_published || $request->user()?->isStaff(), 404);
        $book->load(['category', 'level', 'course']);

        return Inertia::render('Books/Show', [
            'book' => [
                ...$book->toCard(),
                'summary' => $book->summary,
                'license' => $book->license,
                'size' => $book->file_size ? round($book->file_size / 1048576, 1).' Mo' : null,
                'course_slug' => $book->course?->slug,
                'has_file' => (bool) $book->file_path,
                'downloadable' => $book->downloadable,
                'reads' => $book->reads,
            ],
            'canRead' => $book->canBeReadBy($request->user()),
            'readUrl' => route('books.file', $book),
        ]);
    }

    /** Le PDF, lu dans le navigateur ou téléchargé. */
    public function file(Request $request, Book $book): StreamedResponse
    {
        abort_unless($book->file_path && $book->canBeReadBy($request->user()), 403);
        $download = $request->boolean('telecharger');
        abort_if($download && ! $book->downloadable, 403);
        if (! $download && ! $request->headers->has('Range')) {
            $book->increment('reads');
        }

        return Storage::disk('local')->response($book->file_path, $book->slug.'.pdf', ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff'], $download ? 'attachment' : 'inline');
    }
}
