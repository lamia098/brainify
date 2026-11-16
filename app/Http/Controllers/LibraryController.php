<?php

namespace App\Http\Controllers;

use App\Models\GeneratedContent;
use Illuminate\Http\Request;

/** Search, filter and report (Reem's part) over everything generated. */
class LibraryController extends BrainifyController
{
    public function index(Request $request)
    {
        $brands = $this->brands($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'string'],
            'brand' => ['nullable', 'integer'],
            'fav' => ['nullable', 'boolean'],
        ]);

        $base = GeneratedContent::with('brand')->whereIn('brand_id', $brands->pluck('id'));

        $query = (clone $base)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('body', 'like', "%{$term}%")
                ->orWhere('hashtags', 'like', "%{$term}%")
                ->orWhere('product', 'like', "%{$term}%")))
            ->when($filters['platform'] ?? null, fn ($q, $p) => $q->where('platform', $p))
            ->when($filters['brand'] ?? null, fn ($q, $b) => $q->where('brand_id', $b))
            ->when($filters['fav'] ?? false, fn ($q) => $q->where('is_favorite', true));

        return view('app.library', [
            'brands' => $brands,
            'contents' => $query->latest()->paginate(12)->withQueryString(),
            'filters' => $filters,
            'report' => [
                'total' => (clone $base)->count(),
                'favorites' => (clone $base)->where('is_favorite', true)->count(),
                'by_platform' => (clone $base)->selectRaw('platform, count(*) as total')
                    ->groupBy('platform')->pluck('total', 'platform'),
            ],
        ]);
    }

    public function favorite(Request $request, GeneratedContent $content)
    {
        $this->authorizeBrand($request, $content->brand);
        $content->update(['is_favorite' => ! $content->is_favorite]);

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'favorite' => $content->is_favorite])
            : back();
    }

    public function destroy(Request $request, GeneratedContent $content)
    {
        $this->authorizeBrand($request, $content->brand);
        $content->delete();

        return back()->with('toast', 'تم حذف المنشور.');
    }
}
