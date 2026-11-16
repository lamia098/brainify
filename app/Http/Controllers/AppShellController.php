<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** The installed app opens here: brand splash, then the same home page as the website. */
class AppShellController extends Controller
{
    public function splash(Request $request)
    {
        return view('app-shell.splash', [
            'next' => route('home'),
        ]);
    }

    public function offline()
    {
        return view('app-shell.offline');
    }

    /** Marks the onboarding tour as seen (Next to the end, or Skip). */
    public function onboarded(Request $request)
    {
        $request->user()->forceFill(['onboarded_at' => now()])->save();

        return response()->json(['ok' => true]);
    }

    public function restartTour(Request $request)
    {
        $request->user()->forceFill(['onboarded_at' => null])->save();

        return redirect()->route('dashboard');
    }
}
