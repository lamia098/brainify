<?php

namespace App\Http\Controllers;

use App\Models\ContentPlan;
use App\Models\GeneratedContent;
use Illuminate\Http\Request;

class DashboardController extends BrainifyController
{
    public function __invoke(Request $request)
    {
        $brandIds = $request->user()->brands()->pluck('id');

        return view('app.dashboard', [
            'brand' => $this->activeBrand($request),
            'stats' => [
                'brands' => $brandIds->count(),
                'posts' => GeneratedContent::whereIn('brand_id', $brandIds)->count(),
                'week' => GeneratedContent::whereIn('brand_id', $brandIds)->where('created_at', '>=', now()->subDays(7))->count(),
                'scheduled' => ContentPlan::whereIn('brand_id', $brandIds)->where('status', '!=', 'published')
                    ->whereDate('publish_date', '>=', today())->count(),
            ],
            'recent' => GeneratedContent::with('brand')->whereIn('brand_id', $brandIds)->latest()->take(5)->get(),
            'upcoming' => ContentPlan::with('brand')->whereIn('brand_id', $brandIds)->where('status', '!=', 'published')
                ->whereDate('publish_date', '>=', today())->orderBy('publish_date')->take(5)->get(),
        ]);
    }
}
