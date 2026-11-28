<?php

namespace App\Http\Controllers;

use App\Support\EventPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Home', EventPresenter::listing($request, false, $request->user()));
    }
}
