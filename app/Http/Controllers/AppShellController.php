<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** The installed app opens here: brand splash, then sign-in (or the dashboard when signed in). */
class AppShellController extends Controller
{
    public function splash(Request $request)
    {
        return view('app-shell.splash', [
            'next' => $request->user() ? route('dashboard') : route('login'),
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
