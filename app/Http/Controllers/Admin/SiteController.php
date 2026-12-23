<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Actualités, pages légales et réglages de la plateforme. */
class SiteController extends Controller
{
    public function pages(): Response
    {
        return Inertia::render('Admin/Pages', [
            'news' => News::latest('published_at')->latest('id')->get()->map(fn (News $n) => [
                ...$n->toCard(),
                'id' => $n->id,
                'body' => $n->body,
                'summary_raw' => $n->summary,
                'is_published' => $n->is_published,
                'published_at' => $n->published_at?->format('Y-m-d'),
            ]),
            'legal' => [
                'conditions' => Setting::get('legal_conditions', ''),
                'confidentialite' => Setting::get('legal_confidentialite', ''),
                'cookies' => Setting::get('legal_cookies', ''),
            ],
        ]);
    }

    public function storeNews(Request $request): RedirectResponse
    {
        $data = $this->validatedNews($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['user_id'] = $request->user()->id;
        News::create($this->withCover($request, $data));

        return back()->with('success', 'Actualité publiée.');
    }

    public function updateNews(Request $request, News $news): RedirectResponse
    {
        $news->update($this->withCover($request, $this->validatedNews($request), $news));

        return back()->with('success', 'Actualité enregistrée.');
    }

    public function destroyNews(News $news): RedirectResponse
    {
        if ($news->cover_path) {
            Storage::disk('public')->delete($news->cover_path);
        }
        $news->delete();

        return back()->with('success', 'Actualité supprimée.');
    }

    public function updateLegal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'conditions' => ['nullable', 'string', 'max:50000'],
            'confidentialite' => ['nullable', 'string', 'max:50000'],
            'cookies' => ['nullable', 'string', 'max:50000'],
        ]);
        Setting::put(collect($data)->mapWithKeys(fn ($v, $k) => ["legal_{$k}" => $v])->all());

        return back()->with('success', 'Pages légales enregistrées.');
    }

    public function settings(): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => [
                'contact_address' => config('lms.contact.address'),
                'contact_phone' => config('lms.contact.phone'),
                'contact_email' => config('lms.contact.email'),
                'banner' => Setting::get('banner', ''),
                'registration_open' => Setting::get('registration_open', '1') === '1',
                'whatsapp_country' => config('lms.whatsapp_country'),
                'ai_enabled' => (bool) config('lms.ai.enabled'),
                'ai_monthly_budget_usd' => config('lms.ai.monthly_budget_usd'),
            ],
            'status' => [
                'ai_key' => filled(config('lms.ai.api_key')),
                'whatsapp_api' => \App\Support\WhatsApp::apiEnabled(),
                'mail' => config('mail.default'),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contact_address' => ['nullable', 'string', 'max:200'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_email' => ['nullable', 'string', 'max:120'],
            'banner' => ['nullable', 'string', 'max:300'],
            'registration_open' => ['boolean'],
            'whatsapp_country' => ['required', 'digits_between:1,4'],
            'ai_enabled' => ['boolean'],
            'ai_monthly_budget_usd' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);
        Setting::put($data);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    private function validatedNews(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:20000'],
            'is_published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:4096'],
        ]);
    }

    private function withCover(Request $request, array $data, ?News $news = null): array
    {
        unset($data['cover']);
        $data['published_at'] = $data['published_at'] ?? ($news?->published_at ?? now());
        if ($cover = $request->file('cover')) {
            if ($news?->cover_path) {
                Storage::disk('public')->delete($news->cover_path);
            }
            $data['cover_path'] = $cover->store('actualites', 'public');
        }

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'actualite';
        $slug = $base;
        for ($i = 2; News::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
