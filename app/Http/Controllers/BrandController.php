<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends BrainifyController
{
    public function index(Request $request)
    {
        $brands = $request->user()->brands()->withCount(['contents', 'plans'])->latest()->get();
        $editing = $request->query('edit') ? $brands->firstWhere('id', (int) $request->query('edit')) : null;

        return view('app.brands', [
            'brands' => $brands,
            'active' => $this->activeBrand($request),
            'editing' => $editing,
            'creating' => $request->boolean('new') || $brands->isEmpty(),
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()->canUse('brands')) {
            return redirect()->route('billing')->with('toast', $request->user()->limitMessage('brands'));
        }

        $brand = $request->user()->brands()->create($this->validated($request));
        $request->session()->put('brand_id', $brand->id);

        return redirect()->route('studio.index')->with('toast', "تمت إضافة العلامة التجارية «{$brand->name}». ابدأ بكتابة أول منشور.");
    }

    public function update(Request $request, Brand $brand)
    {
        $this->authorizeBrand($request, $brand);
        $brand->update($this->validated($request));

        return redirect()->route('brands.index')->with('toast', 'تم حفظ التعديلات.');
    }

    public function destroy(Request $request, Brand $brand)
    {
        $this->authorizeBrand($request, $brand);
        $brand->delete();
        $request->session()->forget('brand_id');

        return redirect()->route('brands.index')->with('toast', 'تم حذف العلامة التجارية ومحتواها.');
    }

    public function use(Request $request, Brand $brand)
    {
        $this->authorizeBrand($request, $brand);
        $request->session()->put('brand_id', $brand->id);

        return back()->with('toast', "العلامة الحالية: {$brand->name}");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'industry' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'tone' => ['required', 'string', 'max:200'],
            'audience' => ['nullable', 'string', 'max:500'],
            'key_message' => ['nullable', 'string', 'max:300'],
            'main_hashtag' => ['nullable', 'string', 'max:60'],
            'dialect' => ['required', Rule::in(array_keys(config('brainify.dialects')))],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'name.required' => 'اسم العلامة التجارية مطلوب.',
            'tone.required' => 'اختر نبرة العلامة التجارية.',
        ]);
    }
}
