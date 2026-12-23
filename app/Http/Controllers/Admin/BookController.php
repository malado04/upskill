<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\EducationLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Gestion de la bibliothèque : l'administration dépose les PDF dont elle a les droits. */
class BookController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Books/Index', [
            'books' => Book::with(['category', 'level', 'course'])->latest()->get()->map(fn (Book $b) => [
                ...$b->toCard(),
                'id' => $b->id,
                'is_published' => $b->is_published,
                'reads' => $b->reads,
                'has_file' => (bool) $b->file_path,
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Books/Form', ['book' => null, ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $book = Book::create($this->withFiles($request, $data));

        return redirect()->route('admin.books.index')->with('success', "Livre « {$book->title} » ajouté.");
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('Admin/Books/Form', [
            'book' => [
                ...$book->only(['id', 'slug', 'title', 'author', 'summary', 'category_id', 'education_level_id', 'course_id', 'pages', 'license', 'downloadable', 'is_published']),
                'cover_url' => $book->coverUrl(),
                'has_file' => (bool) $book->file_path,
            ],
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validated($request, ! $book->file_path);
        $book->update($this->withFiles($request, $data, $book));

        return redirect()->route('admin.books.index')->with('success', 'Livre enregistré.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $book->delete();

        return back()->with('success', 'Livre supprimé.');
    }

    private function validated(Request $request, bool $fileRequired): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'education_level_id' => ['nullable', 'exists:education_levels,id'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'license' => ['required', 'string', 'max:120'],
            'downloadable' => ['boolean'],
            'is_published' => ['boolean'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:51200'],
            'cover' => ['nullable', 'image', 'max:4096'],
        ], ['file.required' => 'Ajoutez le fichier PDF du livre.', 'license.required' => 'Indiquez les droits : domaine public, licence libre ou autorisation obtenue.']);
    }

    private function withFiles(Request $request, array $data, ?Book $book = null): array
    {
        unset($data['file'], $data['cover']);
        if ($file = $request->file('file')) {
            if ($book?->file_path) {
                Storage::disk('local')->delete($book->file_path);
            }
            $data['file_path'] = $file->store('livres', 'local');
            $data['file_size'] = $file->getSize();
        }
        if ($cover = $request->file('cover')) {
            if ($book?->cover_path) {
                Storage::disk('public')->delete($book->cover_path);
            }
            $data['cover_path'] = $cover->store('livres', 'public');
        }

        return $data;
    }

    private function options(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'levels' => EducationLevel::orderBy('position')->get(['id', 'name']),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'livre';
        $slug = $base;
        for ($i = 2; Book::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
