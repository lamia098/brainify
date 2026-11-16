<?php

namespace App\Http\Controllers;

use App\Services\BrainifyAi;

class PageController extends Controller
{
    public function home()
    {
        return view('site.home');
    }

    public function terms()
    {
        return view('site.terms');
    }

    public function status(BrainifyAi $ai)
    {
        return response()->json($ai->health());
    }
}
