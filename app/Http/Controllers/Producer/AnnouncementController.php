<?php

namespace App\Http\Controllers\Producer;

use App\Models\Event;
use App\Models\User;
use App\Notifications\EventAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class AnnouncementController extends ProducerController
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000'], 'email' => ['boolean']], [], ['body' => 'aviso']);

        $announcement = $event->announcements()->create(['body' => $data['body']]);

        if ($request->boolean('email')) {
            $buyers = User::whereIn('id', $event->orders()->where('status', 'paid')->select('user_id'))
                ->where('status', 'active')->get();
            Notification::send($buyers, new EventAnnouncement($announcement));
        }

        return to_route('producer.events.show', [$event, 'aba' => 'avisos'])->with('success', 'Aviso enviado aos participantes.');
    }
}
