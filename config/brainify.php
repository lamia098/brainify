<?php

return [
    // Where the Python AI service (FastAPI + LangChain) runs
    'ai_url' => env('BRAINIFY_AI_URL', 'http://127.0.0.1:8001'),
    'ai_key' => env('BRAINIFY_AI_KEY', ''),
    'timeout' => (int) env('BRAINIFY_AI_TIMEOUT', 120),

    'default_provider' => env('BRAINIFY_DEFAULT_PROVIDER', 'openai'),

    'providers' => [
        'openai' => ['label' => 'OpenAI', 'hint' => 'صياغة إبداعية دقيقة، ويشمل تفريغ الصوت في تحليل المقاطع'],
    ],

    // TikTok Login Kit + Content Posting API (developers.tiktok.com)
    'tiktok' => [
        'client_key' => env('TIKTOK_CLIENT_KEY'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect' => env('TIKTOK_REDIRECT_URI', env('APP_URL').'/tiktok/callback'),
        'scopes' => 'user.info.basic,video.publish',
        // until TikTok approves the app's audit, every post is private (SELF_ONLY)
        'audited' => (bool) env('TIKTOK_AUDITED', false),
    ],

    // X API v2: OAuth 2.0 with PKCE + chunked media upload (developer.x.com)
    'x' => [
        'client_id' => env('X_CLIENT_ID'),
        'client_secret' => env('X_CLIENT_SECRET'),
        'redirect' => env('X_REDIRECT_URI', env('APP_URL').'/x/callback'),
        'scopes' => 'tweet.read tweet.write users.read media.write offline.access',
    ],

    // Sign-in options (Laravel Socialite: composer require laravel/socialite socialiteproviders/apple)
    'oauth' => [
        'google' => [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
        ],
        'apple' => [
            'client_id' => env('APPLE_CLIENT_ID'),          // the Services ID, e.g. com.yourdomain.brainify.web
            'team_id' => env('APPLE_TEAM_ID'),
            'key_id' => env('APPLE_KEY_ID'),
            'private_key' => env('APPLE_PRIVATE_KEY'),       // contents of the .p8 file (\n for new lines)
            'redirect' => env('APPLE_REDIRECT_URI', env('APP_URL').'/auth/apple/callback'),
        ],
    ],

    'sms' => [
        'driver' => env('BRAINIFY_SMS_DRIVER', 'log'),      // log | twilio | unifonic
        'twilio' => ['sid' => env('TWILIO_SID'), 'token' => env('TWILIO_TOKEN'), 'from' => env('TWILIO_FROM')],
        'unifonic' => ['app_sid' => env('UNIFONIC_APP_SID'), 'sender' => env('UNIFONIC_SENDER', 'Brainify')],
    ],

    'video' => [
        'max_mb' => (int) env('BRAINIFY_MAX_VIDEO_MB', 300),
        'mimes' => ['mp4', 'mov', 'webm'],
    ],

    'privacy_labels' => [
        'PUBLIC_TO_EVERYONE' => 'الجميع',
        'MUTUAL_FOLLOW_FRIENDS' => 'الأصدقاء (المتابعة المتبادلة)',
        'FOLLOWER_OF_CREATOR' => 'المتابعون',
        'SELF_ONLY' => 'أنا فقط',
    ],

    'platforms' => [
        'Instagram' => ['limit' => 2200, 'label' => 'انستقرام'],
        'TikTok' => ['limit' => 2200, 'label' => 'تيك توك'],
        'X' => ['limit' => 280, 'label' => 'إكس'],
        'LinkedIn' => ['limit' => 3000, 'label' => 'لينكدإن'],
        'Snapchat' => ['limit' => 250, 'label' => 'سناب شات'],
    ],

    'dialects' => [
        'najdi' => 'اللهجة النجدية',
        'hijazi' => 'اللهجة الحجازية',
        'gulf' => 'الخليجية البيضاء',
        'msa' => 'العربية الفصحى',
    ],

    'goals' => [
        'awareness' => 'التعريف بالعلامة',
        'sales' => 'زيادة المبيعات',
        'engagement' => 'رفع التفاعل',
        'launch' => 'إطلاق منتج',
        'loyalty' => 'ولاء العملاء',
    ],

    'tones' => ['ودية وقريبة', 'جريئة وواثقة', 'حماسية', 'فخمة وراقية', 'مرحة', 'مهنية', 'إلهامية'],

    // ---- Subscriptions (prices in SAR; yearly = 10 months, two months free) ----
    // null limit = unlimited. Checks = video reviews, posts = Studio generations, both per calendar month.
    'plans' => [
        'free' => [
            'name' => 'مجانية', 'latin' => 'Free', 'pattern' => 'kikko', 'tagline' => 'للتجربة والبداية',
            'monthly' => 0, 'yearly' => 0,
            'limits' => ['checks' => 3, 'posts' => 15, 'brands' => 1],
            'features' => ['3 فحوص مقاطع بالشهر', '15 منشور بالشهر', 'علامة تجارية واحدة', 'النشر على تيك توك وإكس'],
        ],
        'pro' => [
            'name' => 'برو', 'latin' => 'Pro', 'pattern' => 'shippo', 'tagline' => 'لصانعة المحتوى والمشروع الصغير', 'featured' => true,
            'monthly' => 49, 'yearly' => 490,
            'limits' => ['checks' => 30, 'posts' => 300, 'brands' => 3],
            'features' => ['30 فحص مقطع بالشهر', '300 منشور بالشهر', '3 علامات تجارية', 'النشر على تيك توك وإكس'],
        ],
        'business' => [
            'name' => 'بزنس', 'latin' => 'Business', 'pattern' => 'hanabishi', 'tagline' => 'للوكالات والفرق',
            'monthly' => 149, 'yearly' => 1490,
            'limits' => ['checks' => null, 'posts' => null, 'brands' => 10],
            'features' => ['فحوص مقاطع بلا حد', 'منشورات بلا حد', '10 علامات تجارية', 'أولوية في الدعم'],
        ],
    ],

    // Moyasar (moyasar.com): mada, Apple Pay, Visa/Mastercard, STC Pay. Test keys start with pk_test_/sk_test_.
    'billing' => [
        'publishable_key' => env('MOYASAR_PUBLISHABLE_KEY'),
        'secret_key' => env('MOYASAR_SECRET_KEY'),
        'methods' => array_values(array_filter(explode(',', env('MOYASAR_METHODS', 'creditcard,stcpay')))),
        // the owner's accounts always get the top plan, no payment needed
        'owner_emails' => array_values(array_filter(array_map('trim', explode(',', env('BRAINIFY_OWNER_EMAILS', 'lamia16160@gmail.com'))))),
    ],

    'plan_statuses' => [
        'planned' => 'مخطط له',
        'ready' => 'جاهز',
        'published' => 'منشور',
    ],
];
