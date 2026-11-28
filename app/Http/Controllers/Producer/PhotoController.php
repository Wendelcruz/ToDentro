<?php

namespace App\Http\Controllers\Producer;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Até 12 fotos por evento; as imagens são regravadas para apagar metadados (inclusive GPS). */
class PhotoController extends ProducerController
{
    private const MAX = 12;

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $request->validate([
            'photos' => ['required', 'array', 'max:'.self::MAX],
            'photos.*' => ['image', 'max:8192'],
        ], [], ['photos' => 'fotos', 'photos.*' => 'foto']);

        $room = self::MAX - $event->photos()->count();
        $saved = 0;
        $errors = [];
        foreach (array_slice($request->file('photos'), 0, max(0, $room)) as $file) {
            try {
                $event->photos()->create(['path' => ImageStore::save($file, 'photos')]);
                $saved++;
            } catch (RuntimeException $e) {
                $errors[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }

        $redirect = to_route('producer.events.show', [$event, 'aba' => 'fotos']);
        if ($errors) {
            $redirect->with('error', implode(' ', $errors));
        }
        if ($room <= 0) {
            return $redirect->with('error', 'Limite de '.self::MAX.' fotos atingido.');
        }

        return $saved ? $redirect->with('success', "{$saved} foto(s) adicionada(s).") : $redirect;
    }

    public function destroy(Request $request, EventPhoto $photo): RedirectResponse
    {
        $event = $photo->event;
        $this->authorizeEvent($request, $event);
        ImageStore::delete($photo->path);
        $photo->delete();

        return to_route('producer.events.show', [$event, 'aba' => 'fotos']);
    }
}
