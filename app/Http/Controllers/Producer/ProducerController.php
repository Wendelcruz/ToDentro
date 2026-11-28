<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

abstract class ProducerController extends Controller
{
    /** Só o produtor dono (ou admin) gerencia o evento. */
    protected function authorizeEvent(Request $request, Event $event): void
    {
        abort_unless($event->isOwnedBy($request->user()), 403, 'Este evento não é seu.');
    }
}
