<?php
declare(strict_types=1);

function store_home(): void
{
    $featured = db_products(['featured' => 1, 'per' => 8])['items'];
    $newest   = db_products(['sort' => 'newest', 'per' => 4])['items'];
    $deals    = db_products(['sort' => 'price_asc', 'per' => 4, 'in_stock' => 1])['items'];
    $cats     = db_categories();
    view('home', [
        'title'    => setting('shop_name', 'جولدن بيتس') . ' | ' . setting('tagline'),
        'featured' => $featured,
        'newest'   => $newest,
        'deals'    => $deals,
        'cats'     => $cats,
        'sections' => db_home_sections(true),
        'banners'  => db_banners(true),
        'badges'   => Offers::badges(Customer::current()),
    ]);
}

function store_shop(): void
{
    $cat  = trim((string)($_GET['cat'] ?? ''));
    $q    = trim((string)($_GET['q'] ?? ''));
    $sort = (string)($_GET['sort'] ?? 'featured');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $result = db_products(['cat' => $cat, 'q' => $q, 'sort' => $sort, 'page' => $page, 'per' => 12]);
    view('shop', [
        'title'    => 'المتجر | ' . setting('shop_name'),
        'result'   => $result,
        'cats'     => db_categories(),
        'active'   => $cat,
        'q'        => $q,
        'sort'     => $sort,
        'badges'   => Offers::badges(Customer::current()),
    ]);
}

function store_product(string $slug): void
{
    $product = db_product($slug);
    if (!$product) {
        store_not_found();
        return;
    }
    Inventory::expireReservations(Database::pdo());
    view('product', [
        'title'    => $product['name'] . ' | ' . setting('shop_name'),
        'product'  => $product,
        'badges'   => Offers::badges(Customer::current()),
        'variants' => db_variants((int)$product['id']),
        'inv'      => Inventory::row(Database::pdo(), (int)$product['id'], null),
        'related'  => db_related((int)$product['category_id'], (int)$product['id'], 4),
    ]);
}

function store_page_about(): void
{
    view('page', [
        'title' => 'عننا | ' . setting('shop_name'),
        'page'  => 'about',
        'heading' => 'عن ' . setting('shop_name'),
        'blocks' => [
            ['h' => 'بدأنا من حب الحيوانات', 'p' => 'جولدن بيتس محل مستلزمات حيوانات أليفة في شبين الكوم. بدأنا لأننا كنا بندور على مكان واحد يلاقي فيه صاحب الكلب أو القطة كل اللي محتاجه، أكل كويس ومستلزمات مش مضروبة ونصيحة صادقة من حد فاهم.'],
            ['h' => 'بنختار الأكل بنفسنا', 'p' => 'كل دراي أو رطب بنبيعه بنكون عارفين مصدره. لو منتج مش مقتنعين بيه مش بنجيبه، ولو لقينا نوع أنسب لحيوانك بنقولك بصراحة حتى لو أرخص.'],
            ['h' => 'بنعرف الحيوانات اللي بنبيعها', 'p' => 'فريقنا بيعرف الفرق بين احتياجات الكلب الصغير والكبير، والقطة اللي عندها حساسية، والطير اللي محتاج مساحة. اسأل واتساب في أي وقت وهنساعدك تختار.'],
            ['h' => 'التوصيل والدفع', 'p' => 'بنوصل في شبين الكوم والمنوفية، وبنبعت لباقي المحافظات. الدفع كاش عند الاستلام بس، بتستلم وتتأكد من طلبك قبل ما تدفع.'],
        ],
    ]);
}

function store_page_contact(): void
{
    view('page', [
        'title'   => 'كلمنا | ' . setting('shop_name'),
        'page'    => 'contact',
        'heading' => 'كلمنا',
        'blocks'  => [],
    ]);
}

function store_contact_submit(): void
{
    csrf_check();
    $name = trim((string)($_POST['name'] ?? ''));
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors[] = 'اكتب اسمك من فضلك.';
    }
    if (!valid_eg_phone($phone)) {
        $errors[] = 'رقم الموبايل مش صحيح.';
    }
    if (mb_strlen($message) < 5) {
        $errors[] = 'اكتب رسالتك.';
    }
    if ($errors) {
        remember_old(['name' => $name, 'phone' => $phone, 'message' => $message]);
        flash('error', implode(' ', $errors));
        redirect('/contact');
    }
    db_contact_save($name, $phone, $message);
    clear_old();
    flash('success', 'وصلتنا رسالتك. هنتواصل معاك في أقرب وقت.');
    redirect('/contact');
}

function store_page_policy(): void
{
    view('page', [
        'title'   => 'الاستبدال والتوصيل | ' . setting('shop_name'),
        'page'    => 'policy',
        'heading' => 'الاستبدال والتوصيل',
        'blocks'  => [
            ['h' => 'الدفع', 'p' => 'الدفع كاش عند الاستلام بس. بتستلم طلبك، تتأكد من المنتجات، وبعدين تدفع للمندوب. مفيش أي دفع أونلاين ومش بنطلب بيانات كارت.'],
            ['h' => 'التوصيل', 'p' => 'شبين الكوم والمنوفية: من يوم ليومين. القاهرة والجيزة وباقي المحافظات: من يومين لتلاتة. رسوم التوصيل بتظهر في صفحة الدفع قبل ما تأكد الطلب، والتوصيل مجاني فوق ١٥٠٠ ج.م.'],
            ['h' => 'الاستبدال', 'p' => 'لو المنتج وصل مقفول أو تالف، استبدله في نفس اليوم وبنعتذر. الأكل المفتوح ما بيتبدلش لأسباب صحية، لكن لو فيه مشكلة في تاريخ الصلاحية بنستبدله فورًا.'],
            ['h' => 'المنتجات الحية', 'p' => 'الطيور والأسماك والقوارض بتتسلم بعد تأكيد الطلب بالتليفون، عشان نتأكد إنك جاهز للاستلام ونتفق على الوقت.'],
        ],
    ]);
}

function store_page_faq(): void
{
    view('page', [
        'title'   => 'أسئلة شائعة | ' . setting('shop_name'),
        'page'    => 'faq',
        'heading' => 'أسئلة بتتكرر',
        'faqs'    => [
            ['الدفع إزاي؟', 'كاش عند الاستلام بس. بتدفع للمندوب لما تستلم الطلب.'],
            ['بتوصلوا بره المنوفية؟', 'أيوه، بنبعت لكل المحافظات. رسوم التوصيل بتتحدد حسب المحافظة وبتظهر قبل تأكيد الطلب.'],
            ['أقدر أستبدل الأكل لو نوعه مش عاجب حيواني؟', 'الأكل المقفول بيتستبدل خلال ٣ أيام بشرط يكون بحالته. المفتوح ما بيتبدلش.'],
            ['بتوفرولكم أكل للقطط اللي عندها حساسية؟', 'أيوه، عندنا أنواع مخصوصة للحساسية. كلمنا على واتساب وقولنا حالة القطة وهنرشح لك الأنسب.'],
            ['أتابع طلبي إزاي؟', 'من صفحة «تتبع طلبك» برقم الطلب ورقم الموبايل اللي طلبت بيه.'],
        ],
    ]);
}

function store_track_form(): void
{
    view('track', ['title' => 'تتبع طلبك | ' . setting('shop_name'), 'order' => null, 'items' => [], 'error' => '']);
}

function store_track_submit(): void
{
    csrf_check();
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $order = db_order_by_code($code);
    if (!$order || normalize_phone($order['phone']) !== $phone) {
        view('track', ['title' => 'تتبع طلبك | ' . setting('shop_name'), 'order' => null, 'items' => [], 'error' => 'مفيش طلب بالرقم ده مع الموبايل ده. راجع البيانات وجرب تاني.']);
        return;
    }
    view('track', ['title' => 'تتبع طلبك | ' . setting('shop_name'), 'order' => $order, 'items' => db_order_items((int)$order['id']), 'error' => '']);
}

function store_not_found(): void
{
    http_response_code(404);
    view('404', ['title' => 'الصفحة مش موجودة | ' . setting('shop_name')]);
}
