<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Faq;
use App\Models\Module;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VipMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* ----------------------------------------------------------
         * Admin user — change the password on first login.
         *
         * The password is only set when the account is new. An
         * updateOrCreate here would reset it on every seed, and the seed
         * runs on every deployment — which would quietly undo a password
         * the site owner had changed in the admin panel.
         * ---------------------------------------------------------- */
        $admin = User::firstOrNew(['email' => 'admin@tradingpath.test']);
        $admin->name = 'Site Administrator';
        $admin->phone = '';
        $admin->status = User::APPROVED;
        $admin->is_admin = true;
        $admin->approved_at = now();
        $admin->email_verified_at = now();

        if (! $admin->exists) {
            $admin->password = Hash::make('Admin@12345');
        }

        $admin->save();

        /* ----------------------------------------------------------
         * Test accounts (for the client to log in and try the site).
         *   Admin  : admin@techely.com / admin@techely.com
         *   Student: user@techely.com  / user@techely.com
         * Safe to delete later from Admin → Users once real users exist.
         * ---------------------------------------------------------- */
        // The demo accounts keep their password once it exists: a re-seed
        // must not lock the demo owner out of an account they already use.
        // A brand new account still gets the documented demo password.
        $demoAccounts = [
            'admin@techely.com' => [
                'name' => 'Admin (techely)',
                'password' => 'admin@techely.com',
                'is_admin' => true,
            ],
            'user@techely.com' => [
                'name' => 'Demo Student',
                'password' => 'user@techely.com',
                'is_admin' => false,
            ],
        ];

        foreach ($demoAccounts as $email => $attrs) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name = $attrs['name'];
            $user->phone = '';
            $user->status = User::APPROVED;
            $user->is_admin = $attrs['is_admin'];
            $user->approved_at = now();
            $user->email_verified_at = now();

            if (! $user->exists) {
                $user->password = Hash::make($attrs['password']);
            }

            $user->save();
        }

        $testStudent = User::where('email', 'user@techely.com')->first();

        /* ----------------------------------------------------------
         * Settings — every value here is editable from /admin/settings
         * ---------------------------------------------------------- */
        $settings = [
            // Brand
            'brand.name' => ['Trust Income Idea', 'string', 'brand'],
            'brand.tagline' => ['Professional Forex & Income Education', 'string', 'brand'],
            // The SVG is used rather than the JPEG: the logo is drawn at 48
            // pixels in the header, and the JPEG of the same mark weighs 80 KB
            // against 1.3 KB for the SVG.
            'brand.logo' => ['/images/brand/logo-mark.svg', 'image', 'brand'],
            'brand.logo_text' => ['Trust Income Idea', 'string', 'brand'],

            // Hero
            'hero.headline_1' => ['The Asia\'s First All-in-One Platform For', 'string', 'hero'],
            'hero.headline_2' => ['Professional Trading Education.', 'string', 'hero'],
            'hero.subtext' => ['Learn forex trading with a trusted mentor. Manage risk and trade with confidence.', 'text', 'hero'],
            'hero.telegram_url' => ['https://t.me/TradingPathCommunity', 'url', 'hero'],
            'hero.whatsapp_url' => ['', 'url', 'hero'],

            // Batch / countdown
            'batch.date' => ['2027-01-10 21:00:00', 'string', 'batch'],
            'batch.label' => ['Starting on January 10', 'string', 'batch'],
            'batch.timezone' => ['Asia/Dhaka', 'string', 'batch'],
            'batch.course_name' => ['Forex Trading Mastery — Live Cohort', 'string', 'batch'],

            // Hero feature pills
            'pill.1' => ['Premium Monthly Rewards', 'string', 'hero'],
            'pill.2' => ['Live Market Analysis', 'string', 'hero'],
            'pill.3' => ['Dedicated Premium Support', 'string', 'hero'],
            'pill.4' => ['Meet Your Mentor', 'string', 'hero'],

            // Stats bar
            'stat.subscribers' => ['836', 'number', 'stats'],
            'stat.subscribers_label' => ['Our Subscribers', 'string', 'stats'],
            'stat.traders' => ['20', 'number', 'stats'],
            'stat.traders_label' => ['Active Traders', 'string', 'stats'],
            'stat.students' => ['10000', 'number', 'stats'],
            'stat.students_label' => ['Active Students', 'string', 'stats'],
            'stat.years' => ['3', 'number', 'stats'],
            'stat.years_label' => ['Years Experience', 'string', 'stats'],
            'stats.youtube_channel_id' => ['', 'string', 'stats'],
            'stats.youtube_api_key' => ['', 'string', 'stats'],

            // Mentor
            'mentor.name' => ['Path Sir', 'string', 'mentor'],
            'mentor.role' => ['Professional Forex Trader', 'string', 'mentor'],
            'mentor.photo' => ['', 'image', 'mentor'],
            'mentor.bio' => ['Helping beginners master forex trading through live mentorship, trading psychology and strict risk management.', 'text', 'mentor'],
            'mentor.stat_courses' => ['3+', 'string', 'mentor'],
            'mentor.stat_students' => ['10K+', 'string', 'mentor'],
            'mentor.stat_profit' => ['Millions in Profit', 'string', 'mentor'],
            'mentor.stat_experience' => ['5 YEARS', 'string', 'mentor'],
            'mentor.verified_badges' => ['Forex,Futures,Stocks,Options', 'string', 'mentor'],
            'mentor.quote' => ['Consistency is the key to success in trading. Stay disciplined — results will follow.', 'text', 'mentor'],

            // VIP checker
            'vip.heading' => ['Trading Path Community', 'string', 'vip'],
            'vip.subheading' => ['VIP Member', 'string', 'vip'],
            'vip.desc' => ['Check your VIP status and unlock exclusive community benefits.', 'text', 'vip'],
            'vip.turnstile_site_key' => ['', 'string', 'vip'],
            'vip.turnstile_secret_key' => ['', 'string', 'vip'],

            // Community / social
            'social.telegram_main' => ['https://t.me/TradingPathCommunity', 'url', 'social'],
            'social.telegram_signals' => ['https://t.me/TradingPathSignals', 'url', 'social'],
            'social.telegram_group' => ['https://t.me/TradingPathGroup', 'url', 'social'],
            'social.telegram_public_id' => ['@TradingPathOfficial', 'string', 'social'],
            'social.telegram_personal_id' => ['@TradingPathSupport', 'string', 'social'],
            'social.youtube' => ['https://youtube.com/@TradingPath', 'url', 'social'],
            'social.youtube_handle' => ['YouTube.com/@TradingPath', 'string', 'social'],
            'social.facebook' => ['https://facebook.com/TradingPath', 'url', 'social'],
            'social.facebook_handle' => ['facebook.com/TradingPath', 'string', 'social'],
            'social.tiktok' => ['https://tiktok.com/@tradingpath', 'url', 'social'],
            'social.tiktok_handle' => ['tiktok.com/@tradingpath', 'string', 'social'],
            'social.instagram' => ['https://instagram.com/tradingpath', 'url', 'social'],
            'social.instagram_handle' => ['instagram.com/tradingpath', 'string', 'social'],

            // Brokers (affiliate links from admin)
            // The "wordmark" flag marks a logo that already spells the brand
            // name. Those cards must not repeat the name in a caption, and
            // they are rendered wide rather than as a square symbol. Exness and
            // Quotex ship wordmarks; Binance and Pocket Option are symbol-only
            // assets, so they keep their text label.
            'brokers' => [json_encode([
                ['name' => 'Exness', 'type' => 'forex', 'url' => '#', 'logo' => 'exness-white', 'wordmark' => true, 'enabled' => true],
                ['name' => 'Quotex', 'type' => 'binary', 'url' => '#', 'logo' => 'quotex', 'wordmark' => true, 'enabled' => true],
                ['name' => 'Binance', 'type' => 'crypto', 'url' => '#', 'logo' => 'binance', 'wordmark' => false, 'enabled' => true],
                ['name' => 'Pocket Option', 'type' => 'binary', 'url' => '#', 'logo' => 'pocketoption', 'wordmark' => false, 'enabled' => true],
            ]), 'json', 'brokers'],
            'brokers.default' => ['Exness', 'string', 'brokers'],

            // Videos / academy
            'academy.video_1' => ['https://www.youtube.com/watch?v=2MVNe67zCyY', 'url', 'academy'],
            'academy.video_2' => ['https://www.youtube.com/watch?v=ZwL11tUfeXg', 'url', 'academy'],
            'academy.video_1_thumb' => ['/images/videos/forex-beginner-30min.jpg', 'image', 'academy'],
            'academy.video_2_thumb' => ['/images/videos/forex-full-course-2026.jpg', 'image', 'academy'],
            'inside.video_url' => ['https://www.youtube.com/watch?v=2MVNe67zCyY', 'url', 'academy'],
            'inside.video_thumb' => ['/images/videos/forex-beginner-30min.jpg', 'image', 'academy'],

            // Testimonials header
            'testimonials.heading' => ['Trusted by 10,000+ Successful Students', 'string', 'testimonials'],
            'testimonials.percent' => ['99', 'number', 'testimonials'],
            'testimonials.percent_label' => ['Of Students Were Served Successfully', 'string', 'testimonials'],

            // Contact
            'contact.email' => ['support@trustincomeidea.com', 'string', 'contact'],
            'contact.response_time' => ['Within 24 hours for email', 'string', 'contact'],
            'contact.availability' => ['Available 24/7 globally', 'string', 'contact'],

            // Manual payment instructions (client supplies the real numbers)
            'payment.bkash_number' => ['', 'string', 'payment'],
            'payment.nagad_number' => ['', 'string', 'payment'],
            'payment.instructions' => ['Send the exact course price to one of the numbers above, then paste the TrxID and upload a screenshot below.', 'text', 'payment'],

            // Community QR images (uploaded in admin → saved as public URLs)
            'community.qr_signals' => ['', 'image', 'social'],
            'community.qr_official' => ['', 'image', 'social'],

            // Footer
            'footer.about' => ['We focus on helping every student grow through step-by-step guidance, real market insights, and hands-on learning.', 'text', 'footer'],
            'footer.copyright' => ['© '.date('Y').' Trading Path Academy. All rights reserved.', 'string', 'footer'],

            // Giveaway
            'giveaway.enabled' => ['1', 'boolean', 'giveaway'],
            'giveaway.heading' => ['Monthly Giveaway', 'string', 'giveaway'],
            'giveaway.prize' => ['Funded trading account + 1-on-1 session', 'string', 'giveaway'],
            'giveaway.desc' => ['Every month we reward our active community members. Winners are selected from our official Telegram group.', 'text', 'giveaway'],
            'giveaway.date' => ['Last Saturday of every month', 'string', 'giveaway'],
            'giveaway.cta_url' => ['https://t.me/TradingPathCommunity', 'url', 'giveaway'],

            // Animations / misc
            'site.maintenance' => ['0', 'boolean', 'system'],
            'site.maintenance_message' => [
                'We are updating the site and will be back shortly. If you have already paid, your enrollment is safe — we will confirm by email.',
                'text',
                'system',
            ],
            'analytics.ga4' => ['', 'string', 'analytics'],
            'analytics.meta_pixel' => ['', 'string', 'analytics'],
            'support.tickets_enabled' => ['1', 'boolean', 'support'],
            'chat.enabled' => ['1', 'boolean', 'support'],
            'rag.enabled' => ['1', 'boolean', 'support'],
            'rag.fallback' => ['I don\'t have that information in the course guide — please contact support.', 'text', 'support'],
            'rag.openai_key' => ['', 'string', 'support'],
            'rag.base_url' => ['https://api.openai.com/v1', 'string', 'support'],
            'rag.chat_model' => ['gpt-4o-mini', 'string', 'support'],
            'rag.embedding_model' => ['text-embedding-3-small', 'string', 'support'],
        ];

        foreach ($settings as $key => [$value, $type, $group]) {
            // Settings are seeded once and then owned by the admin panel.
            // A reseed must not roll back the logo, the hero copy, the
            // contact details or the API keys that were changed in the
            // admin — that is the "one change wipes everything" bug.
            //
            // The only exception: a row that exists but holds no value at
            // all is filled in, so a fresh install still gets defaults.
            $setting = Setting::firstOrNew(['key' => $key]);
            if (! $setting->exists) {
                $setting->fill(['value' => $value, 'type' => $type, 'group' => $group])->save();
            } elseif (($setting->value === null || $setting->value === '') && $value !== '') {
                $setting->update(['value' => $value]);
            }
        }

        // Settings are read through a forever cache; drop it so a fresh seed is seen immediately.
        Cache::forget('settings.all');

        /* ----------------------------------------------------------
         * Courses (free first by position, then paid)
         *
         * firstOrCreate, not updateOrCreate: the seeded courses are only a
         * starting point. Once the admin has edited a title, a tagline, the
         * price or the bullets, a later reseed must not silently roll those
         * edits back — the admin's work has to survive.
         * ---------------------------------------------------------- */
        $support = Course::firstOrCreate(
            ['slug' => 'premium-live-trade-support'],
            [
                'title' => 'Premium Live Trade Support',
                'tagline' => 'Live Market Analysis & Trade Guidance',
                'badge' => 'ADVANCED',
                'level' => 'ADVANCED',
                'duration_label' => 'Ongoing',
                'price' => 0,
                'currency' => 'USD',
                'bullets' => [
                    'Telegram-Based Live Trade Updates',
                    'Real-Time Forex and Gold Market Analysis',
                    'Clear Entry, Stop-Loss, and Take-Profit Levels',
                    'Smart Risk Management Guidance',
                    'Technical, Fundamental and Sentiment Insights',
                    'Daily Trade Setups and Market Reviews',
                    'Live Support for Trade Planning',
                ],
                'description' => 'Stay in the loop with daily live analysis and high-probability setups delivered straight to your Telegram.',
                'trading_type' => 'forex',
                'status' => 'published',
                'is_featured' => true,
                'position' => 1,
            ]
        );

        $forex = Course::firstOrCreate(
            ['slug' => 'forex-trading-advance-course'],
            [
                'title' => 'Forex Trading Advance Course',
                'tagline' => 'Beginner to Advanced Trading Masterclass',
                'badge' => 'BEGINNER TO ADVANCED',
                'level' => 'BEGINNER TO ADVANCED',
                'duration_label' => '10 sessions',
                'price' => 99,
                'currency' => 'USD',
                'bullets' => [
                    'Beginner to Advanced Forex Training',
                    'Live Chart Analysis with Entry & Exit Planning',
                    'SMC, ICT, Price Action & Market Structure',
                    'Backtesting & Strategy Building',
                    'Trade Feedback & Performance Review',
                    'Risk & Capital Management',
                    '24/7 Market Updates & Learning Support',
                ],
                'description' => 'A complete beginner-to-advanced journey covering SMC, ICT, price action, market structure, backtesting and live trade execution.',
                'trading_type' => 'forex',
                'status' => 'published',
                'is_featured' => true,
                'position' => 2,
            ]
        );

        $consult = Course::firstOrCreate(
            ['slug' => 'trading-consultation'],
            [
                'title' => 'Trading Consultation',
                'tagline' => 'Personalized Forex & Stock Trading Support',
                'badge' => 'PRO',
                'level' => 'PRO',
                'duration_label' => 'Developing',
                'price' => 0,
                'currency' => 'USD',
                'bullets' => [
                    'Trading and Investment Roadmap & Guidance',
                    'Personalized Trading Consultation',
                    'Forex & Stock Investment Roadmap',
                    'Strategy Review & Improvement',
                    'Risk and Capital Management Plan',
                    'One-on-One Mentorship with the mentor',
                ],
                'description' => 'Personal guidance tailored to your goals, current level and capital.',
                'trading_type' => 'forex',
                'status' => 'coming_soon',
                'is_featured' => false,
                'position' => 3,
            ]
        );

        // The free support track gets a welcome module so its lesson player works out of the box.
        $supportModule = Module::firstOrCreate(
            ['course_id' => $support->id, 'title' => 'Welcome & Setup'],
            ['day_range' => 'Day 1', 'position' => 1]
        );
        $supportModule->lessons()->firstOrCreate(
            ['title' => 'How to use this program'],
            ['position' => 1]
        );

        // Modules + lessons for the flagship course
        $curriculum = [
            ['Trading Concepts and Risk Management', 'Days 1–9', [
                'SMC, ICT & Order Flow Concepts',
                'Risk Management, Position Sizing & Trading Discipline',
                'Real-Life Strategy Building',
            ]],
            ['Market Analysis & Live Trading', 'Days 10–21', [
                'Market Mechanics, Structure & Liquidity',
                'Price Action, Supply & Demand Zones & Key Levels',
                'Multi-Timeframe Analysis & Daily Bias',
                'Fundamental News, Chart Patterns & Live Trade Execution',
            ]],
            ['Trade Management & Performance Review', 'Days 22–30', [
                'Trade Management & Trading Psychology',
                'Strategy Backtesting & Performance Analysis',
                'Final Live Q&A Session',
            ]],
        ];

        $pos = 0;
        foreach ($curriculum as $mIndex => [$mTitle, $dayRange, $lessons]) {
            $module = Module::firstOrCreate(
                ['course_id' => $forex->id, 'title' => $mTitle],
                ['day_range' => $dayRange, 'position' => $mIndex + 1]
            );
            foreach ($lessons as $lIndex => $lessonTitle) {
                $pos++;
                // Only the position is seeded. The video id and duration are
                // owned by the admin's playlist import / lesson editor, so
                // they must survive a reseed instead of being wiped to null.
                $module->lessons()->firstOrCreate(
                    ['title' => $lessonTitle],
                    ['position' => $lIndex + 1]
                );
            }
        }

        /* ----------------------------------------------------------
         * Testimonials (placeholder — replace with REAL client reviews)
         * ---------------------------------------------------------- */
        if (Testimonial::count() === 0) {
            $testimonials = [
                ['Rafiq Hasan', 'Forex Trading Advance Course', 'The live sessions made market structure click for me. Step-by-step explanations helped me trade with confidence.', 'en', 5],
                ['Nusrat Jahan', 'Trading Consultation', 'I stopped relying on signals and learned to build my own strategy. I feel far more comfortable reading charts now.', 'en', 5],
                ['Tanvir Ahmed', 'Forex Trading Advance Course', 'Risk management lessons completely changed how I size my positions. My drawdowns are now under control.', 'en', 5],
                ['Sadia Rahman', 'Premium Live Trade Support', 'The daily live analysis is practical and clear. Entry, stop and target are explained, not just handed over.', 'en', 5],
                ['Imran Kabir', 'Forex Trading Advance Course', 'Simple, clear and practical. The psychology lessons improved my mindset more than anything else.', 'en', 5],
            ];
            foreach ($testimonials as $i => [$name, $course, $quote, $lang, $rating]) {
                Testimonial::create([
                    'name' => $name,
                    'course' => $course,
                    'quote' => $quote,
                    'language' => $lang,
                    'rating' => $rating,
                    'published' => true,
                    'position' => $i + 1,
                ]);
            }
        }

        /* ----------------------------------------------------------
         * FAQs (7 — #6 must state no profit guarantee)
         * ---------------------------------------------------------- */
        if (Faq::count() === 0) {
            $faqs = [
                ['What is Trading Path Academy and how does it help traders?', 'Trading Path Academy is a trading education platform for learning forex trading, technical analysis, price action, market structure, risk management, trading psychology and live market analysis.'],
                ['Is Trading Path Academy good for beginner forex traders?', 'Yes. We are built for beginners who want to learn step by step, starting from basic market understanding through to chart analysis, price action, risk management and trading discipline.'],
                ['What will I learn in the Forex Trading Advance Course?', 'You will learn market structure, price action trading, SMC, ICT concepts, technical analysis, fundamental analysis, backtesting, risk management, trading psychology and strategy building.'],
                ['Do you provide live market analysis and trading guidance?', 'Yes. We provide live market analysis and trading guidance where our mentor explains chart setups, market structure, entry and exit logic, risk management and trade planning in a practical way.'],
                ['Does Trading Path Academy cover forex, metals, indices, gold and other global markets?', 'Yes. We help traders learn forex, metals, indices, gold and other global markets through technical analysis, price action, market structure, risk management and live market guidance.'],
                ['Does Trading Path Academy guarantee trading profit?', 'No. Trading involves risk, and no course or market analysis can guarantee profit. We focus on education, discipline, risk management and practical trading skills so traders can make informed decisions.'],
                ['What are SMC, ICT, order blocks, liquidity, market structure shifts and fair value gaps?', 'These are Smart Money Concepts used by ICT traders. We teach how order blocks, liquidity, market structure shifts and fair value gaps connect with real market analysis.'],
            ];
            foreach ($faqs as $i => [$q, $a]) {
                Faq::create(['question' => $q, 'answer' => $a, 'position' => $i + 1, 'published' => true]);
            }
        }

        /* ----------------------------------------------------------
         * Static pages
         * ---------------------------------------------------------- */
        // Static pages are seeded once. The page editor owns the body
        // afterwards, so a reseed must not roll the copy back.
        Page::firstOrCreate(['key' => 'about'], [
            'title' => 'About Us',
            'meta_description' => 'Learn how Trading Path Academy helps students grow with step-by-step guidance and smart analysis.',
            'body' => '<p>Trading Path Academy helps students learn forex trading through step-by-step guidance, smart analysis and practical skills that make trading possible.</p><p>We combine live market sessions, structured courses and one-to-one mentorship to help traders build a disciplined, professional approach to the markets.</p><p>Trading involves risk. Choose regulated brokers and always trade with proper risk management.</p>',
        ]);
        Page::firstOrCreate(['key' => 'terms'], [
            'title' => 'Terms & Policies',
            'meta_description' => 'Terms and policies for using Trading Path Academy.',
            'body' => '<h3>Acceptance of Terms</h3><p>By accessing this website you agree to these terms. Content is for educational purposes only and is not financial advice.</p><h3>Risk Disclosure</h3><p>Trading forex and CFDs involves significant risk and may not be suitable for every investor. Losses can exceed deposits.</p><h3>Refund Policy</h3><p>Please contact support before purchasing a course to understand our refund terms.</p><h3>No Profit Guarantee</h3><p>We do not and cannot guarantee any trading profit.</p>',
        ]);
        Page::firstOrCreate(['key' => 'privacy'], [
            'title' => 'Privacy Policy',
            'meta_description' => 'How Trading Path Academy collects and protects your data.',
            'body' => '<p>We collect only the information required to provide our services: account details, contact information and VIP status data you submit. We never sell your data.</p><p>Contact support for any data removal request.</p>',
        ]);

        /* ----------------------------------------------------------
         * Demo VIP member (replace with the client's CSV)
         * ---------------------------------------------------------- */
        VipMember::updateOrCreate(
            ['broker' => 'exness', 'account_id' => '1234567890', 'email' => 'demo-vip@example.com'],
            ['status' => 'active', 'member_label' => 'VIP Member', 'notes' => 'Demo row — safe to delete.']
        );

        /* ----------------------------------------------------------
         * Demo enrollments — the test accounts are approved on every seeded
         * course, so the whole catalogue can be opened without enrolling
         * by hand each time.
         *
         * The rows are created once and left in place: a later reseed must
         * not drop access, and must not reset the student's lesson
         * progress. Only the seeded demo accounts are touched.
         * ---------------------------------------------------------- */
        if ($testStudent) {
            app(\App\Services\DemoEnrollmentService::class)->syncAll();
        }
    }
}
