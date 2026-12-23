<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Les alertes de la personne : nouveaux travaux, nouvelles leçons, nouveaux cours dans ses domaines. */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $items = $user->notifications()->latest()->take(100)->get()->map(fn ($n) => [
            'id' => $n->id,
            'type' => $n->data['type'] ?? 'info',
            'title' => $n->data['title'] ?? '',
            'body' => $n->data['body'] ?? '',
            'url' => $n->data['url'] ?? null,
            'unread' => $n->read_at === null,
            'when' => $n->created_at->locale('fr')->diffForHumans(),
        ]);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('Notifications', [
            'items' => $items,
            'layout' => $user->isStaff() ? 'admin' : 'learner',
        ]);
    }
}
