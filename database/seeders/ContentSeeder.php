<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['About', 'about', 'We started Brada with a simple idea: fewer, better things. Every piece is chosen for its fabric, its cut and the way it makes you feel.', true, 'من نحن', 'بدأنا برادا بفكرة بسيطة: أشياء أقل وأفضل. كل قطعة تُختار لقماشها وقصّتها وللشعور الذي تمنحه لك.'],
            ['FAQ', 'faq', 'How long does delivery take? Orders inside Amman arrive in 1–2 working days, elsewhere in Jordan within 3–4. Can I return an item? Yes, within 14 days, unworn with tags.', true, 'الأسئلة الشائعة', 'كم يستغرق التوصيل؟ الطلبات داخل عمّان تصل خلال 1–2 يوم عمل، وبقية مناطق الأردن خلال 3–4 أيام. هل يمكنني إرجاع قطعة؟ نعم، خلال 14 يوماً، غير مستخدمة وبالعلامات الأصلية.'],
            ['Shipping & returns', 'shipping-returns', 'Delivery is free on orders over JOD 50. Returns are free within 14 days — email us and we will arrange a pickup.', true, 'الشحن والإرجاع', 'التوصيل مجاني للطلبات فوق 50 ديناراً. الإرجاع مجاني خلال 14 يوماً — راسلنا وسنرتّب الاستلام.'],
            ['Size guide', 'size-guide', 'Our menswear is cut generously. If you are between sizes, take the smaller one for a closer fit. Chest measurements in cm: S 96, M 102, L 108, XL 114, XXL 120. Shoes are in EU sizes 40–45.', true, 'دليل المقاسات', 'ملابسنا الرجالية بقصّة واسعة. إذا كنت بين مقاسين، اختر الأصغر لقصة أقرب. مقاسات الصدر بالسنتيمتر: S 96، M 102، L 108، XL 114، XXL 120. الأحذية بمقاسات أوروبية 40–45.'],
            ['Privacy policy', 'privacy', 'We only collect the details needed to fulfil your order and never sell your data.', true, 'سياسة الخصوصية', 'نجمع فقط البيانات اللازمة لإتمام طلبك ولا نبيع بياناتك أبداً.'],
            ['Terms of sale', 'terms', 'By placing an order you agree to our delivery and returns policies.', true, 'شروط البيع', 'بإتمام الطلب فإنك توافق على سياسات التوصيل والإرجاع لدينا.'],
        ];

        foreach ($pages as $position => [$title, $slug, $content, $footer, $titleAr, $contentAr]) {
            $page = Page::firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'translations' => ['ar' => [
                        'title' => $titleAr,
                        'content' => '<p>'.$contentAr.'</p>',
                        'meta_title' => $titleAr.' — Brada',
                        'meta_description' => Str::limit($contentAr, 150),
                    ]],
                    'content' => '<p>'.$content.'</p>',
                    'status' => 'published',
                    'show_in_footer' => $footer,
                    'position' => $position,
                    'meta_title' => $title.' — Brada',
                    'meta_description' => Str::limit($content, 150),
                ],
            );

            if (! $page->translation('ar', 'title')) {
                $page->update(['translations' => ['ar' => [
                    'title' => $titleAr,
                    'content' => '<p>'.$contentAr.'</p>',
                    'meta_title' => $titleAr.' — Brada',
                    'meta_description' => Str::limit($contentAr, 150),
                ]]]);
            }
        }

        $this->seedMenus();
        $this->seedHomepage();
        $this->seedMarketing();
        $this->seedReviews();
    }

    protected function seedMenus(): void
    {
        $header = Menu::firstOrCreate(['location' => 'header'], ['name' => 'Header']);
        $footerOne = Menu::firstOrCreate(['location' => 'footer_1'], ['name' => 'Footer — shop']);
        $footerTwo = Menu::firstOrCreate(['location' => 'footer_2'], ['name' => 'Footer — help']);

        // Menswear departments in the order a Jordanian menswear shop uses.
        // Header labels are short so every department fits on one line.
        $oldLabels = ['Journal', 'Shirts', 'Knitwear', 'Trousers', 'Outerwear', 'Tees & Sweats', 'Accessories'];

        $this->syncMenu($header, [
            ['New in', 'url', '/shop?sort=newest', 'وصل حديثاً'],
            ['T-Shirts', 'category', 't-shirts-polos'],
            ['Shirts', 'category', 'shirts'],
            ['Sweaters', 'category', 'sweaters-hoodies'],
            ['Pants', 'category', 'pants-jeans'],
            ['Suits', 'category', 'suits-jackets'],
            ['Shoes', 'category', 'shoes'],
            ['Accessories', 'category', 'accessories'],
        ], $oldLabels);

        $this->syncMenu($footerOne, [
            ['New in', 'url', '/shop?sort=newest', 'وصل حديثاً'],
            ['T-Shirts & Polos', 'category', 't-shirts-polos'],
            ['Shirts', 'category', 'shirts'],
            ['Sweaters & Hoodies', 'category', 'sweaters-hoodies'],
            ['Pants & Jeans', 'category', 'pants-jeans'],
            ['Suits & Jackets', 'category', 'suits-jackets'],
            ['Shoes', 'category', 'shoes'],
            ['Accessories', 'category', 'accessories'],
        ], $oldLabels);

        $this->syncMenu($footerTwo, [
            ['About', 'page', 'about', 'من نحن'],
            ['Shipping & returns', 'page', 'shipping-returns', 'الشحن والإرجاع'],
            ['Size guide', 'page', 'size-guide', 'دليل المقاسات'],
            ['Contact', 'url', '/contact', 'تواصل معنا'],
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $items
     * @param  array<int, string>  $drop  labels from older seeds that must go
     */
    protected function syncMenu(Menu $menu, array $items, array $drop = []): void
    {
        MenuItem::where('menu_id', $menu->id)->whereIn('target', ['women', 'men'])->delete();

        if ($drop !== []) {
            MenuItem::where('menu_id', $menu->id)->whereIn('label', $drop)->delete();
        }

        foreach ($items as $position => $item) {
            [$label, $type, $target] = $item;
            $labelAr = $item[3] ?? null;

            MenuItem::updateOrCreate(
                ['menu_id' => $menu->id, 'label' => $label],
                [
                    'type' => $type,
                    'target' => $target,
                    'position' => $position,
                    'translations' => $labelAr ? ['ar' => ['label' => $labelAr]] : null,
                ],
            );
        }

        // Keep positions unique and sequential so the nav order is stable.
        $menu->items()->orderBy('position')->orderBy('id')->get()
            ->values()
            ->each(fn (MenuItem $item, int $index) => $item->update(['position' => $index]));
    }

    protected function seedHomepage(): void
    {
        if (HomepageSection::exists()) {
            return;
        }

        Banner::firstOrCreate(['title' => 'The winter collection'], [
            'subtitle' => 'Heavyweight wool, soft cashmere and pieces made to be worn for years.',
            'translations' => ['ar' => [
                'title' => 'تشكيلة الشتاء',
                'subtitle' => 'صوف ثقيل وكشمير ناعم وقطع مصممة لتُلبس لسنوات.',
                'button_text' => 'تسوّق التشكيلة',
            ]],
            'image_desktop' => 'brand/plaque-banner.webp',
            'image_mobile' => 'brand/plaque-mobile.webp',
            'link' => '/shop?sort=newest',
            'button_text' => 'Shop the collection',
            'placement' => 'home_hero',
            'position' => 0,
            'is_active' => true,
        ]);

        Banner::firstOrCreate(['title' => 'Mid-season sale'], [
            'subtitle' => 'Up to 30% off selected pieces. While stocks last.',
            'translations' => ['ar' => [
                'title' => 'تخفيضات منتصف الموسم',
                'subtitle' => 'خصم يصل إلى 30% على قطع مختارة. حتى نفاد الكمية.',
                'button_text' => 'تسوّق التخفيضات',
            ]],
            'image_desktop' => 'demo/promo.jpg',
            'link' => '/collections/mid-season-sale',
            'button_text' => 'Shop the sale',
            'placement' => 'home_promo',
            'position' => 0,
            'is_active' => true,
        ]);

        $collection = Collection::firstOrCreate(['slug' => 'mid-season-sale'], [
            'name' => 'Mid-season sale',
            'translations' => ['ar' => [
                'name' => 'تخفيضات منتصف الموسم',
                'description' => 'قطع مختارة من مواسم سابقة بأسعار مخفضة حتى نفاد الكمية.',
            ]],
            'type' => 'rules',
            'rules' => ['on_sale' => true, 'limit' => 8],
            'description' => 'Selected pieces from past seasons, reduced while stocks last.',
            'is_active' => true,
        ]);

        if (! $collection->translation('ar', 'name')) {
            $collection->update(['translations' => ['ar' => [
                'name' => 'تخفيضات منتصف الموسم',
                'description' => 'قطع مختارة من مواسم سابقة بأسعار مخفضة حتى نفاد الكمية.',
            ]]]);
        }

        $sections = [
            ['hero', null, 'Stories in fabric', ['limit' => 3], ['ar' => ['subtitle' => 'قصص من القماش']]],
            ['new_arrivals', 'New in', 'The latest pieces to arrive in the studio', ['limit' => 8], ['ar' => ['title' => 'وصل حديثاً', 'subtitle' => 'أحدث القطع التي وصلت إلى الاستوديو']]],
            ['category_tiles', 'Shop by category', 'T-shirts, shirts, pants, suits and more', ['limit' => 8], ['ar' => ['title' => 'تسوّق حسب الفئة', 'subtitle' => 'تيشيرتات وقمصان وبناطيل وبدلات والمزيد']]],
            ['featured_collection', 'Mid-season sale', 'Up to 30% off selected styles', ['collection_id' => $collection->id, 'limit' => 8], ['ar' => ['title' => 'تخفيضات منتصف الموسم', 'subtitle' => 'خصم يصل إلى 30% على تصاميم مختارة']]],
            ['story', 'Our story', null, ['body' => 'We work with small mills and family-run workshops. Natural fibres, generous cuts, and a palette that lives together.', 'image' => 'demo/story.jpg', 'cta_label' => 'Read more', 'cta_url' => '/page/about'], ['ar' => ['title' => 'قصتنا', 'body' => 'نعمل مع مصانع صغيرة وورش عائلية. أقمشة طبيعية وقصّات واسعة وألوان تتناسق معاً.', 'cta_label' => 'اقرأ المزيد']]],
            ['best_sellers', 'Best sellers', 'The pieces you keep coming back to', ['limit' => 8], ['ar' => ['title' => 'الأكثر مبيعاً', 'subtitle' => 'القطع التي تعود إليها دائماً']]],
            ['testimonials', 'In their words', 'Notes from people who wear Brada', [], ['ar' => ['title' => 'بكلماتهم', 'subtitle' => 'ملاحظات من يرتدون برادا']]],
            ['gallery', '@brada', 'Tag us to be featured', ['limit' => 6], ['ar' => ['title' => '@brada', 'subtitle' => 'أشر إلينا لتظهر هنا']]],
            ['newsletter', 'Join the list', 'Early access, styling notes and private sales', [], ['ar' => ['title' => 'انضم إلى القائمة', 'subtitle' => 'وصول مبكر للقطع الجديدة ونصائح التنسيق والعروض الخاصة']]],
        ];

        foreach ($sections as $position => $section) {
            [$type, $title, $subtitle, $config] = $section;
            $translations = $section[4] ?? null;

            HomepageSection::create([
                'type' => $type,
                'title' => $title,
                'translations' => $translations,
                'subtitle' => $subtitle,
                'config' => $config,
                'position' => $position,
                'is_active' => true,
            ]);
        }
    }

    protected function seedMarketing(): void
    {
        Coupon::firstOrCreate(['code' => 'WELCOME10'], [
            'name' => 'First order',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 25,
            'max_uses' => 500,
            'per_user_limit' => 1,
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->addMonths(6),
            'is_active' => true,
        ]);

        Coupon::firstOrCreate(['code' => 'FREESHIP'], [
            'name' => 'Free delivery',
            'type' => 'free_shipping',
            'value' => 0,
            'min_order' => 30,
            'is_active' => true,
        ]);

        Coupon::firstOrCreate(['code' => 'THANKYOU5'], [
            'name' => 'Five dinars off',
            'type' => 'fixed',
            'value' => 5,
            'min_order' => 40,
            'max_uses' => 200,
            'is_active' => true,
        ]);

        foreach (['noor@example.com', 'sami@example.com', 'rana@example.com', 'omar@example.com'] as $email) {
            NewsletterSubscriber::firstOrCreate(['email' => $email], ['status' => 'subscribed', 'token' => Str::random(40)]);
        }
    }

    protected function seedReviews(): void
    {
        if (Review::exists()) {
            return;
        }

        $customer = User::where('email', 'layla@example.com')->first();
        $products = Product::inRandomOrder()->limit(6)->get();

        $testimonials = [
            [
                'rating' => 5,
                'title' => 'Beautifully made',
                'body' => 'The fabric is heavier than I expected in the best way, and the fit is exactly as described. I have worn it three times this week.',
                'title_ar' => 'مصنوعة بإتقان',
                'body_ar' => 'القماش أثقل مما توقعت وبأفضل شكل، والمقاس مطابق تماماً للوصف. ارتديته ثلاث مرات هذا الأسبوع.',
            ],
            [
                'rating' => 5,
                'title' => 'My new favourite',
                'body' => 'Beautiful weight and the colour is even better in person. It has already become the piece I reach for every morning.',
                'title_ar' => 'المفضلة الجديدة',
                'body_ar' => 'وزن القماش رائع واللون أجمل على الطبيعة. أصبحت القطعة التي أختارها كل صباح.',
            ],
            [
                'rating' => 4,
                'title' => 'Runs a little large',
                'body' => 'Lovely quality and quick delivery. I would take one size down next time, but the cut is generous and comfortable.',
                'title_ar' => 'المقاس أكبر قليلاً',
                'body_ar' => 'جودة رائعة وتوصيل سريع. سآخذ مقاساً أصغر في المرة القادمة، لكن القصّة واسعة ومريحة.',
            ],
            [
                'rating' => 5,
                'title' => 'Worth every penny',
                'body' => 'You can feel the difference in the finishing — clean seams, a proper lining and no pilling after several washes.',
                'title_ar' => 'تستحق كل قرش',
                'body_ar' => 'تلاحظ الفرق في التشطيب — خياطة نظيفة وبطانة متقنة ودون توبّر بعد عدة غسلات.',
            ],
        ];

        foreach ($products as $index => $product) {
            $testimonial = $testimonials[$index % count($testimonials)];

            Review::create([
                'product_id' => $product->id,
                'user_id' => $customer?->id,
                'author_name' => $customer?->name ?? 'Layla H.',
                'rating' => $testimonial['rating'],
                'title' => $testimonial['title'],
                'translations' => ['ar' => [
                    'title' => $testimonial['title_ar'],
                    'body' => $testimonial['body_ar'],
                ]],
                'body' => $testimonial['body'],
                'status' => 'approved',
            ]);
        }

        Review::create([
            'product_id' => $products->first()?->id ?? Product::first()->id,
            'author_name' => 'Pending Guest',
            'rating' => 4,
            'title' => 'Lovely colour',
            'body' => 'Lovely colour and quick delivery, though I would size down next time.',
            'status' => 'pending',
        ]);
    }
}
