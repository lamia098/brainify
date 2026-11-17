<?php

namespace App\Http\Controllers;

use App\Models\ContentPlan;
use App\Models\GeneratedContent;
use Illuminate\Http\Request;

class DashboardController extends BrainifyController
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $brandIds = $user->brands()->pluck('id');
        $postsCount = GeneratedContent::whereIn('brand_id', $brandIds)->count();
        $plansCount = ContentPlan::whereIn('brand_id', $brandIds)->count();
        $guide = [
            ['done' => $brandIds->isNotEmpty(), 'title' => 'أضف علامتك التجارية', 'text' => 'اسمها ولونها ونبرتها وجمهورها، ليخرج كل شيء بأسلوبها.', 'route' => route('brands.index', ['new' => 1]), 'cta' => 'أضف علامة', 'locked' => false],
            ['done' => $postsCount > 0, 'title' => 'اكتب أول منشور', 'text' => 'في الاستوديو: اختر المنصة واكتب الفكرة، ويكتب Brainify المنشور والهاشتاقات.', 'route' => route('studio.index'), 'cta' => 'افتح الاستوديو', 'locked' => false],
            ...($user->canSeeDesigner() ? [['done' => $user->designs()->exists(), 'title' => 'صمّم أول تصميم', 'text' => 'في المصمم: تصميم منشور بصورة، أو موشن جرافيكس جاهز لتيك توك وسناب.', 'route' => route('designer.index'), 'cta' => 'افتح المصمم', 'locked' => false]] : []),
            ['done' => $user->videos()->exists(), 'title' => 'افحص مقطعًا قبل نشره', 'text' => 'ارفع المقطع، ويعطيك درجة وملاحظات ووصفًا مقترحًا.', 'route' => route('videos.index'), 'cta' => 'افحص مقطعًا', 'locked' => false],
            ['done' => $plansCount > 0, 'title' => 'خطّط لأسبوعك', 'text' => 'خطة يومية للحملة: فكرة ونوع محتوى ونص لكل يوم.', 'route' => route('planner.index'), 'cta' => 'خطة محتوى', 'locked' => ! $user->allows('planner')],
        ];

        return view('app.dashboard', [
            'brand' => $this->activeBrand($request),
            'guide' => $guide,
            'planName' => $user->planInfo()['name'],
            'isFree' => $user->currentPlan() === 'free',
            'stats' => [
                'brands' => $brandIds->count(),
                'posts' => $postsCount,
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
