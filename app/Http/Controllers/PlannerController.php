<?php

namespace App\Http\Controllers;

use App\Models\ContentPlan;
use App\Services\BrainifyAi;
use App\Services\BrainifyAiException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlannerController extends BrainifyController
{
    public function index(Request $request)
    {
        $brand = $this->activeBrand($request);

        return view('app.planner', [
            'brands' => $this->brands($request),
            'brand' => $brand,
            'plans' => $brand
                ? $brand->plans()->orderBy('publish_date')->get()->groupBy('plan_name')->sortKeysDesc()
                : collect(),
        ]);
    }

    public function generate(Request $request, BrainifyAi $ai)
    {
        if (! $request->user()->allows('planner')) {
            return redirect()->route('billing')->with('toast', $request->user()->lockMessage('planner'));
        }
        $platforms = array_keys(config('brainify.platforms'));
        $data = $request->validate([
            'brand_id' => ['required', 'integer'],
            'product' => ['required', 'string', 'min:2', 'max:1500'],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => [Rule::in($platforms)],
            'days' => ['required', 'integer', 'between:1,30'],
            'language' => ['required', Rule::in(['Arabic', 'English'])],
            'provider' => ['nullable', Rule::in(array_keys(config('brainify.providers')))],
        ], [
            'product.required' => 'اكتب اسم الحملة أو المنتج.',
            'platforms.required' => 'اختر منصة واحدة على الأقل.',
        ]);

        $brand = $this->ownBrand($request, $data['brand_id']);
        $request->session()->put('brand_id', $brand->id);
        $data['provider'] ??= $request->user()->ai_provider;

        try {
            $result = $ai->plan($brand, [
                'product' => $data['product'],
                'platforms' => $data['platforms'],
                'days' => (int) $data['days'],
                'language' => $data['language'],
                'provider' => $data['provider'] ?? config('brainify.default_provider'),
            ]);
        } catch (BrainifyAiException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $name = 'خطة '.$data['product'].' ('.now()->format('Y/m/d H:i').')';
        foreach ($result['items'] as $item) {
            $brand->plans()->create([
                'plan_name' => mb_substr($name, 0, 250),
                'platform' => $item['platform'],
                'publish_date' => $item['publish_date'],
                'content_type' => $item['content_type'] ?? null,
                'content_idea' => $item['idea'],
                'suggested_text' => $item['suggested_text'],
            ]);
        }

        return redirect()->route('planner.index')->with('toast', 'تم حفظ خطة من '.count($result['items']).' أيام.');
    }

    public function status(Request $request, ContentPlan $plan)
    {
        $this->authorizeBrand($request, $plan->brand);
        $plan->update($request->validate([
            'status' => ['required', Rule::in(array_keys(config('brainify.plan_statuses')))],
        ]));

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    public function destroy(Request $request, ContentPlan $plan)
    {
        $this->authorizeBrand($request, $plan->brand);
        ContentPlan::where('brand_id', $plan->brand_id)->where('plan_name', $plan->plan_name)->delete();

        return back()->with('toast', 'تم حذف الخطة.');
    }
}
