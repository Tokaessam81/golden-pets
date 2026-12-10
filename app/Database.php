<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $cfg = app_config('db');
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if ($cfg['driver'] === 'mysql') {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']);
            self::$pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        } else {
            $dir = dirname($cfg['sqlite_path']);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            self::$pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, $options);
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
        }
        return self::$pdo;
    }

    /** ينشئ الجداول لو مش موجودة، ويزرع البيانات أول مرة بس. */
    public static function migrate(): void
    {
        $pdo = self::pdo();
        try {
            $pdo->query('SELECT 1 FROM settings LIMIT 1');
            self::upgrade();
            self::upgradeProductImages();
            return; // متسطبّع خلاص
        } catch (Throwable $e) {
            // لسه ما تسطبّعش
        }
        $mysql = app_config('db')['driver'] === 'mysql';
        $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $tables = [
            "CREATE TABLE IF NOT EXISTS settings (
                skey VARCHAR(64) NOT NULL PRIMARY KEY,
                svalue TEXT
            )$engine",
            "CREATE TABLE IF NOT EXISTS admin_users (
                id $pk,
                username VARCHAR(60) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                display_name VARCHAR(120) NOT NULL,
                last_login_at VARCHAR(19) NULL,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id $pk,
                ip VARCHAR(64) NOT NULL,
                username VARCHAR(60) NOT NULL,
                success INT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS categories (
                id $pk,
                slug VARCHAR(80) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL,
                icon VARCHAR(40) NOT NULL DEFAULT '',
                tagline VARCHAR(160) NOT NULL DEFAULT '',
                sort INT NOT NULL DEFAULT 0,
                active INT NOT NULL DEFAULT 1
            )$engine",
            "CREATE TABLE IF NOT EXISTS products (
                id $pk,
                slug VARCHAR(120) NOT NULL UNIQUE,
                name VARCHAR(200) NOT NULL,
                category_id INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                old_price DECIMAL(10,2) NULL,
                stock INT NOT NULL DEFAULT 0,
                sku VARCHAR(60) NOT NULL DEFAULT '',
                short_desc VARCHAR(400) NOT NULL DEFAULT '',
                description TEXT,
                image VARCHAR(200) NOT NULL DEFAULT '',
                badge VARCHAR(60) NOT NULL DEFAULT '',
                featured INT NOT NULL DEFAULT 0,
                rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
                reviews_count INT NOT NULL DEFAULT 0,
                active INT NOT NULL DEFAULT 1,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS product_variants (
                id $pk,
                product_id INT NOT NULL,
                label VARCHAR(80) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                stock INT NOT NULL DEFAULT 0,
                sort INT NOT NULL DEFAULT 0
            )$engine",
            "CREATE TABLE IF NOT EXISTS coupons (
                id $pk,
                code VARCHAR(40) NOT NULL UNIQUE,
                type VARCHAR(10) NOT NULL DEFAULT 'percent',
                value DECIMAL(10,2) NOT NULL,
                min_total DECIMAL(10,2) NOT NULL DEFAULT 0,
                max_uses INT NOT NULL DEFAULT 0,
                uses INT NOT NULL DEFAULT 0,
                active INT NOT NULL DEFAULT 1,
                expires_at VARCHAR(19) NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS orders (
                id $pk,
                code VARCHAR(20) NOT NULL UNIQUE,
                customer_name VARCHAR(120) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                phone_alt VARCHAR(20) NOT NULL DEFAULT '',
                governorate VARCHAR(60) NOT NULL,
                city VARCHAR(80) NOT NULL,
                address VARCHAR(300) NOT NULL,
                notes VARCHAR(500) NOT NULL DEFAULT '',
                subtotal DECIMAL(10,2) NOT NULL,
                delivery_fee DECIMAL(10,2) NOT NULL,
                discount DECIMAL(10,2) NOT NULL DEFAULT 0,
                total DECIMAL(10,2) NOT NULL,
                coupon_code VARCHAR(40) NOT NULL DEFAULT '',
                payment_method VARCHAR(20) NOT NULL DEFAULT 'cod',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                ip VARCHAR(64) NOT NULL DEFAULT '',
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS order_items (
                id $pk,
                order_id INT NOT NULL,
                product_id INT NULL,
                variant_id INT NULL,
                name VARCHAR(200) NOT NULL,
                variant_label VARCHAR(80) NOT NULL DEFAULT '',
                price DECIMAL(10,2) NOT NULL,
                qty INT NOT NULL,
                line_total DECIMAL(10,2) NOT NULL,
                image VARCHAR(200) NOT NULL DEFAULT ''
            )$engine",
            "CREATE TABLE IF NOT EXISTS order_history (
                id $pk,
                order_id INT NOT NULL,
                status VARCHAR(20) NOT NULL,
                note VARCHAR(200) NOT NULL DEFAULT '',
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS points_ledger (
                id $pk,
                customer_id INT NOT NULL,
                order_id INT NULL,
                delta INT NOT NULL,
                balance_after INT NOT NULL,
                reason VARCHAR(120) NOT NULL DEFAULT '',
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS rewards (
                id $pk,
                title VARCHAR(120) NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'fixed',
                value DECIMAL(10,2) NOT NULL DEFAULT 0,
                product_id INT NULL,
                points_cost INT NOT NULL DEFAULT 0,
                active INT NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS reward_redemptions (
                id $pk,
                reward_id INT NOT NULL,
                customer_id INT NOT NULL,
                points_spent INT NOT NULL DEFAULT 0,
                status VARCHAR(12) NOT NULL DEFAULT 'issued',
                order_id INT NULL,
                created_at VARCHAR(19) NOT NULL,
                used_at VARCHAR(19) NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS cart_suggestions (
                id $pk,
                product_id INT NOT NULL,
                sort INT NOT NULL DEFAULT 0,
                active INT NOT NULL DEFAULT 1,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS customers (
                id $pk,
                phone VARCHAR(20) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL DEFAULT '',
                password_hash VARCHAR(255) NOT NULL,
                verified_at VARCHAR(19) NULL,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS customer_addresses (
                id $pk,
                customer_id INT NOT NULL,
                label VARCHAR(40) NOT NULL DEFAULT '',
                receiver VARCHAR(120) NOT NULL DEFAULT '',
                phone VARCHAR(20) NOT NULL DEFAULT '',
                governorate VARCHAR(60) NOT NULL,
                city VARCHAR(80) NOT NULL,
                address VARCHAR(300) NOT NULL,
                notes VARCHAR(300) NOT NULL DEFAULT '',
                is_default INT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS otp_codes (
                id $pk,
                phone VARCHAR(20) NOT NULL,
                purpose VARCHAR(20) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                attempts INT NOT NULL DEFAULT 0,
                max_attempts INT NOT NULL DEFAULT 5,
                expires_at VARCHAR(19) NOT NULL,
                used_at VARCHAR(19) NULL,
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS otp_outbox (
                id $pk,
                otp_id INT NOT NULL,
                phone VARCHAR(20) NOT NULL,
                code_text VARCHAR(10) NOT NULL,
                status VARCHAR(12) NOT NULL DEFAULT 'pending',
                created_at VARCHAR(19) NOT NULL,
                sent_at VARCHAR(19) NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS inventory (
                id $pk,
                product_id INT NOT NULL,
                variant_id INT NOT NULL DEFAULT 0,
                sealed_units INT NOT NULL DEFAULT 0,
                unit_weight_grams INT NOT NULL DEFAULT 0,
                loose_grams INT NOT NULL DEFAULT 0,
                reserved_grams INT NOT NULL DEFAULT 0,
                updated_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS stock_movements (
                id $pk,
                product_id INT NOT NULL,
                variant_id INT NOT NULL DEFAULT 0,
                order_id INT NULL,
                kind VARCHAR(20) NOT NULL,
                units_delta INT NOT NULL DEFAULT 0,
                grams_delta INT NOT NULL DEFAULT 0,
                sealed_after INT NOT NULL DEFAULT 0,
                loose_after INT NOT NULL DEFAULT 0,
                note VARCHAR(200) NOT NULL DEFAULT '',
                created_at VARCHAR(19) NOT NULL
            )$engine",
            "CREATE TABLE IF NOT EXISTS contact_messages (
                id $pk,
                name VARCHAR(120) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                message TEXT NOT NULL,
                created_at VARCHAR(19) NOT NULL
            )$engine",
        ];
        foreach ($tables as $sql) {
            $pdo->exec($sql);
        }
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_cat ON products (category_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_created ON orders (created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_items_order ON order_items (order_id)');

        self::upgrade();
        self::seed($pdo);
    }

    private static function seed(PDO $pdo): void
    {
        $now = date('Y-m-d H:i:s');

        $cfg = app_config('admin');
        $st = $pdo->prepare('SELECT COUNT(*) FROM admin_users');
        if ((int)$st->fetchColumn() === 0) {
            $ins = $pdo->prepare('INSERT INTO admin_users (username, password_hash, display_name, created_at) VALUES (?,?,?,?)');
            $ins->execute([$cfg['username'], password_hash($cfg['password'], PASSWORD_DEFAULT), $cfg['name'], $now]);
        }

        $defaults = [
            'shop_name'        => 'جولدن بيتس',
            'shop_name_en'     => 'Golden Pets',
            'tagline'          => 'كل حاجة بتاعتك وبتاعة صحابك اللي فروهم',
            'phone'            => '01025293240',
            'whatsapp'         => '201025293240',
            'address'          => 'البر الشرقي - أمام بازار الجمهورية، شبين الكوم، المنوفية',
            'hours'            => 'كل يوم من 10 ص إلى 11 م - الجمعة من 2 م',
            'announce'         => 'توصيل لحد باب البيت في شبين الكوم والمنوفية • الدفع كاش عند الاستلام',
            'free_delivery_over'=> '1500',
            'cod_note'         => 'الدفع كاش عند الاستلام بس. بتستلم وتتأكد من طلبك قبل ما تدفع.',
            'instagram'        => '',
            'facebook'         => 'https://www.facebook.com/people/Golden-Pets/100085503206651/',
            'points_per_10_egp' => '1',
            'points_expiry_months' => '6',
        ];
        $ins = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)');
        foreach ($defaults as $k => $v) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE skey = ?');
            $chk->execute([$k]);
            if ((int)$chk->fetchColumn() === 0) {
                $ins->execute([$k, $v]);
            }
        }

        $cats = [
            ['dogs',   'كلاب',   'icon-dog',    'أكل، ألعاب، ومستلزمات'],
            ['cats',   'قطط',    'icon-cat',    'دراي، رطب، ورمل'],
            ['birds',  'طيور',   'icon-bird',   'أقفاص وحبوب'],
            ['fish',   'أسماك',  'icon-fish',   'أحواض وأكل'],
            ['small',  'قوارض',  'icon-rodent', 'هامستر وأرانب'],
        ];
        $catIds = [];
        $cins = $pdo->prepare('INSERT INTO categories (slug, name, icon, tagline, sort, active) VALUES (?,?,?,?,?,1)');
        $cchk = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
        foreach ($cats as $i => $c) {
            $cchk->execute([$c[0]]);
            $id = $cchk->fetchColumn();
            if (!$id) {
                $cins->execute([$c[0], $c[1], $c[2], $c[3], $i]);
                $id = (int)$pdo->lastInsertId();
            }
            $catIds[$c[0]] = (int)$id;
        }

        $pchk = $pdo->prepare('SELECT COUNT(*) FROM products');
        if ((int)$pchk->fetchColumn() > 0) {
            return;
        }

        $products = [
            ['royal-canin-maxi', 'رويال كانين ماكسي أدلت', 'dogs', 4850, null, 20, 'GP-RC-MAX', 'دراي فود لكلاب الكبيرة، غني بالبروتين ومقوي للمفاصل.', 'تركيبة مخصوصة للكلاب الكبيرة فوق ٢٦ كجم. البروتين العالي بيحافظ على العضلات، والمكملات بتدعم المفاصل والقلب. الكيس محكم الغلق بيحافظ على نكهة الأكل لحد آخر يوم.', 'royal-canin-maxi.jpg', 'الأكثر مبيعًا', 1, 4.9, 128, [['4 كجم', 1650, 9], ['15 كجم', 4850, 6]]],
            ['pedigree-beef', 'بيديجري لحم بقري', 'dogs', 620, 700, 40, 'GP-PED-BF', 'دراي فود بنكهة اللحمة لكلاب البيت.', 'خلطة كاملة ومتوازنة بفيتامينات ومعادن لكل الكلاب البالغة. قطع صغيرة سهلة المضغ، وبتناسب الكلاب اللي بتاكل بسرعة.', 'pedigree-beef.jpg', 'خصم', 1, 4.6, 64, [['1.5 كجم', 340, 25], ['3 كجم', 620, 15]]],
            ['dog-collar-leash', 'طوق وسلسلة لكلاب المشي', 'dogs', 285, null, 30, 'GP-CLR-01', 'طوق مبطن وسلسلة قصيرة للتمشية اليومية.', 'خامة نايلون متينة والقطعة المعدنية مقاومة للصدأ. الطوق مبطن من الداخل عشان ما يجرحش رقبة الكلب في المشي الطويل.', 'dog-collar-leash.jpg', '', 0, 4.7, 41, [['صغير', 285, 12], ['متوسط', 310, 10], ['كبير', 340, 8]]],
            ['dog-harness', 'حزام مشي مريح H-Harness', 'dogs', 340, 400, 18, 'GP-HRN-02', 'بيوزع الشد على الجسم بدل الرقبة.', 'مخصوص للكلاب اللي بتشد في المشي. الحزام بيوزع الحمل على الصدر والكتف، وبيقلل ضغط الرقبة خصوصًا في الكلاب الصغيرة والكلاب اللي عندها مشاكل تنفس.', 'dog-harness.jpg', 'خصم', 1, 4.8, 73, [['متوسط', 340, 10], ['كبير', 390, 8]]],
            ['dog-bed', 'سرير كلاب دائري مبطن', 'dogs', 780, null, 9, 'GP-BED-03', 'سرير دائري بإطار مرتفع للدفء والأمان.', 'الإطار المرتفع بيدي الكلب إحساس الأمان، والحشوة اللينة مريحة للمفاصل. الغطاء بينزع ويتغسل في الغسالة.', 'dog-bed.jpg', '', 0, 4.5, 29, [['متوسط', 780, 6], ['كبير', 980, 3]]],
            ['dog-toy-ball', 'كورة ألعاب مضغ للكلاب', 'dogs', 95, null, 40, 'GP-BAL-04', 'كورة مطاطية متينة بتفرفش الكلب وبتنضف أسنانه.', 'مطاط طبيعي غير سام، بتستحمل المضغ المتوسط. النقوش البارزة بتساعد في تنضيف الأسنان وتقليل الجير.', 'dog-toy-ball.jpg', '', 0, 4.4, 52, []],
            ['dog-shampoo', 'شامبو كلاب لطيف على الجلد', 'dogs', 190, null, 22, 'GP-SHM-05', 'شامبو ٥٠٠ مل بريحة هادية وpH متوازن.', 'بينضف الفرو من غير ما يشيل الزيوت الطبيعية. مناسب للحمام المتكرر، وبيقلل الحكة والرايحة.', 'dog-shampoo.jpg', '', 0, 4.6, 37, []],
            ['dog-treats', 'مكافآت مضغ للكلاب', 'dogs', 145, null, 35, 'GP-TRT-06', 'عظام مضغ بتساعد في تنضيف الأسنان.', 'مكافأة مناسبة للتدريب أو بين الوجبات. الخامة بتستحمل المضغ وبتنضف الأسنان في نفس الوقت.', 'dog-treats.jpg', '', 0, 4.3, 45, []],
            ['whiskas-dry', 'ويسكاس دراي للقطط البالغة', 'cats', 310, null, 25, 'GP-WHK-01', 'دراي فود بنكهة اللحمة والدجاج ١.٤ كجم.', 'تركيبة متوازنة للقطط البالغة فوق سنة. الحبيبات صغيرة ومقرمشة، فيها أوميجا ٣ و٦ لفرو لامع وصحة الجلد.', 'whiskas-dry.jpg', 'الأكثر مبيعًا', 1, 4.7, 96, []],
            ['sheba-pouch', 'شيبا باوتش تونة للقطط', 'cats', 55, null, 60, 'GP-SHB-02', 'أكل رطب جاهز، القطة هتخلصه في دقيقة.', 'قطع تونة طرية في صلصة خفيفة، بتشجع القطط اللي بتاكل قليل أو بتدور على نكهة. مناسبة كوجبة أساسية أو إضافة على الدراي.', 'sheba-pouch.jpg', '', 1, 4.8, 88, [['كيس', 55, 40], ['٤ أكياس', 199, 20]]],
            ['cat-litter', 'رمل قطط بنتونايت', 'cats', 320, 380, 30, 'GP-LTR-03', 'رمل متكتل بيشيل الريحة بسرعة.', 'بنتونايت طبيعي بيتكتل في ثواني وبيحبس الريحة. قليل الغبار عشان ما يضايقش القطة أو بيتك.', 'cat-litter.jpg', 'خصم', 1, 4.5, 61, [['5 لتر', 180, 20], ['10 لتر', 320, 10]]],
            ['cat-tree', 'بيت قط ومخربش خشب', 'cats', 1250, null, 5, 'GP-TRE-04', 'بيت ومخربش ومساحة لعب في حاجة واحدة.', 'خشب MDF مغطى بموكيت ناعم. فيه بيت مغلق للراحة، ومخربش طويل بيحمي أثاثك من مخالب القطة.', 'cat-tree.jpg', 'جديد', 1, 4.9, 34, []],
            ['cat-toy', 'لعبة ريش للقطط', 'cats', 110, null, 40, 'GP-TOY-05', 'عصاية بريش بتفرفش القطة وتحركها.', 'الريش الطبيعي بيرفع غريزة الصيد عند القطة. اللعب اليومي بيقلل التوتر ويمنع تخريب الأثاث.', 'cat-toy.jpg', '', 0, 4.6, 58, []],
            ['cat-carrier', 'شنطة سفر للقطط والكلاب الصغيرة', 'cats', 690, 780, 8, 'GP-CAR-06', 'شنطة بتهوية كويسة وقاعدة ثابتة.', 'مناسبة للدكتور وللسفر. شبك تهوية من ثلاث جهات، وقاعدة صلبة بتخلي الحيوان ثابت وحاسس بالأمان.', 'cat-carrier.jpg', 'خصم', 0, 4.7, 26, []],
            ['grooming-brush', 'فرشاة تمشيط وإزالة الشعر', 'cats', 165, null, 26, 'GP-BRS-07', 'بتشيل الشعر الميت قبل ما يتنثر في البيت.', 'شعيرات دقيقة بتنضف الفرو وتقلل الكرات الشعرية. مقبض مريح لليد، ومناسبة للقطط والكلاب.', 'grooming-brush.jpg', '', 0, 4.5, 42, []],
            ['bird-cage', 'قفص طيور ٤٥ سم', 'birds', 950, null, 6, 'GP-CAGE-01', 'قفص بمساحة للحركة وفتحة واسعة للتنضيف.', 'معدن مقاوم للصدأ وقاعدة بتتجمع فيها المخلفات. بياخد عصفورين صغيرين أو ببغاء متوسط.', 'bird-cage.jpg', '', 0, 4.4, 19, []],
            ['bird-seed', 'خلطة حبوب للطيور ١ كجم', 'birds', 120, null, 35, 'GP-SEED-02', 'خلطة حبوب متنوعة للطيور الصغيرة.', 'دخن وحبة البركة وحبوب تانية بنسبة متوازنة. بتدي الطير الطاقة اللي محتاجها في اليوم.', 'bird-seed.jpg', '', 0, 4.3, 31, []],
            ['bird-swing', 'أرجوحة خشب للطيور', 'birds', 95, null, 25, 'GP-SWG-03', 'أرجوحة بتخلي الطير يتحرك ويلعب.', 'خشب طبيعي آمن على الطيور، بتتعلق في القفص وبتشجع الطير على الحركة واللعب.', 'bird-swing.jpg', '', 0, 4.2, 17, []],
            ['aquarium-kit', 'حوض أسماك ٦٠ سم بفلتر وإضاءة', 'fish', 1450, 1650, 4, 'GP-AQK-01', 'حوض كامل جاهز للتشغيل من أول يوم.', 'زجاج سميك مع فلتر داخلي وإضاءة LED. بيشيل أسماك المياه العذبة، وسهل التنضيف.', 'aquarium-kit.jpg', 'خصم', 1, 4.6, 22, []],
            ['fish-food', 'أكل أسماك ألوان ١٠٠ جم', 'fish', 85, null, 40, 'GP-FSF-02', 'رقائق بتطفو وبتنزل بالتدريج.', 'بتناسب أسماك الزينة الصغيرة. فيها مكونات بتقوي اللون وبتدعم المناعة، وكمية صغيرة بتكفي لأسابيع.', 'fish-food.jpg', '', 0, 4.4, 27, []],
            ['hamster-cage', 'قفص هامستر مع أدوات', 'small', 720, null, 7, 'GP-HAM-01', 'قفص بمساحة للحركة وعجلة ودور للقفز.', 'مقاس مناسب لهامستر واحد أو اتنين. فيه عجلة جري وقاعدة ثابتة وسهل التنضيف.', 'hamster-cage.jpg', '', 0, 4.5, 15, []],
            ['rabbit-food', 'أكل أرانب ٢ كجم', 'small', 190, null, 24, 'GP-RBT-02', 'بيليتس متوازنة للأرانب والقوارض.', 'ألياف عالية مهمة لهضم الأرانب، وفيتامينات بتدعم النمو والصحة العامة.', 'rabbit-food.jpg', '', 0, 4.3, 21, []],
            ['water-fountain', 'مشربة أوتوماتيك ٢ لتر', 'cats', 430, null, 15, 'GP-WTR-08', 'مياه متجددة وفلتر بشيل الشعر.', 'المياه الجارية بتشجع القطة على الشرب، وده بيمنع مشاكل الكلى. الفلتر بيشيل الشعر والشوائب.', 'water-fountain.jpg', 'جديد', 0, 4.7, 38, []],
            ['food-bowl', 'طبق ستانلس ستيل', 'dogs', 140, null, 32, 'GP-BWL-09', 'ستانلس ما بيصداش وسهل التنضيف.', 'قاعدة مانعة للانزلاق، وستانلس آمن على الأكل. بينضف في الغسالة أو بالإيد.', 'food-bowl.jpg', '', 0, 4.4, 33, []],
            ['pet-vitamins', 'فيتامينات للقطط والكلاب', 'cats', 220, null, 20, 'GP-VIT-10', 'قطارة ٥٠ مل بتقوي المناعة والشهية.', 'مكمل سائل بفيتامينات B والزنك. بيساعد في الفترات اللي الحيوان بيقل فيها أكله أو بعد المرض.', 'pet-vitamins.jpg', '', 0, 4.6, 24, []],
            ['litter-box', 'صندوق رمل مغلق', 'cats', 540, null, 11, 'GP-BOX-11', 'مغلق وبيحفظ الريحة ومريح للقطة.', 'غطاء بيقلل تناثر الرمل والريحة. سهل الفك والتنضيف، وفيه فلتر كربون.', 'litter-box.jpg', '', 0, 4.5, 30, []],
        ];
        $pins = $pdo->prepare('INSERT INTO products (slug, name, category_id, price, old_price, stock, sku, short_desc, description, image, badge, featured, rating, reviews_count, active, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)');
        $vins = $pdo->prepare('INSERT INTO product_variants (product_id, label, price, stock, sort) VALUES (?,?,?,?,?)');
        foreach ($products as $p) {
            $pins->execute([
                $p[0], $p[1], $catIds[$p[2]], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10], $p[11], $p[12], $p[13], $now,
            ]);
            $pid = (int)$pdo->lastInsertId();
            foreach (($p[14] ?? []) as $i => $v) {
                $vins->execute([$pid, $v[0], $v[1], $v[2], $i]);
            }
        }

        $cins2 = $pdo->prepare('INSERT INTO coupons (code, type, value, min_total, max_uses, uses, active) VALUES (?,?,?,?,?,0,1)');
        foreach ([['WELCOME10', 'percent', 10, 0, 0], ['FIRST100', 'fixed', 100, 800, 0]] as $c) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM coupons WHERE code = ?');
            $chk->execute([$c[0]]);
            if ((int)$chk->fetchColumn() === 0) {
                $cins2->execute($c);
            }
        }
        self::upgrade();
    }

    /** ترقية إضافية: أعمدة جديدة وجداول المخزون بالوزن — من غير ما تلمس البيانات القديمة. */
    private static function upgrade(): void
    {
        $pdo = self::pdo();
        $mysql = app_config('db')['driver'] === 'mysql';
        $pk = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $pdo->exec("CREATE TABLE IF NOT EXISTS inventory (
            id $pk, product_id INT NOT NULL, variant_id INT NOT NULL DEFAULT 0,
            sealed_units INT NOT NULL DEFAULT 0, unit_weight_grams INT NOT NULL DEFAULT 0,
            loose_grams INT NOT NULL DEFAULT 0, reserved_grams INT NOT NULL DEFAULT 0,
            updated_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS points_ledger (
            id $pk, customer_id INT NOT NULL, order_id INT NULL, delta INT NOT NULL,
            balance_after INT NOT NULL, reason VARCHAR(120) NOT NULL DEFAULT '', created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS rewards (
            id $pk, title VARCHAR(120) NOT NULL, type VARCHAR(20) NOT NULL DEFAULT 'fixed',
            value DECIMAL(10,2) NOT NULL DEFAULT 0, product_id INT NULL, points_cost INT NOT NULL DEFAULT 0,
            active INT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS reward_redemptions (
            id $pk, reward_id INT NOT NULL, customer_id INT NOT NULL, points_spent INT NOT NULL DEFAULT 0,
            status VARCHAR(12) NOT NULL DEFAULT 'issued', order_id INT NULL,
            created_at VARCHAR(19) NOT NULL, used_at VARCHAR(19) NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS cart_suggestions (
            id $pk, product_id INT NOT NULL, sort INT NOT NULL DEFAULT 0, active INT NOT NULL DEFAULT 1, created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS discounts (
            id $pk, title VARCHAR(120) NOT NULL DEFAULT '', type VARCHAR(20) NOT NULL DEFAULT 'cart_total',
            value_type VARCHAR(10) NOT NULL DEFAULT 'percent', value DECIMAL(10,2) NOT NULL DEFAULT 0,
            min_total DECIMAL(10,2) NOT NULL DEFAULT 0, starts_at VARCHAR(19) NULL, ends_at VARCHAR(19) NULL,
            active INT NOT NULL DEFAULT 1, stackable INT NOT NULL DEFAULT 0, priority INT NOT NULL DEFAULT 0,
            coupon_code VARCHAR(40) NULL, max_uses INT NOT NULL DEFAULT 0, uses INT NOT NULL DEFAULT 0,
            created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS discount_targets (
            id $pk, discount_id INT NOT NULL, target_type VARCHAR(12) NOT NULL DEFAULT 'product',
            target_id INT NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS banners (
            id $pk, title VARCHAR(160) NOT NULL DEFAULT '', subtitle VARCHAR(300) NOT NULL DEFAULT '',
            image VARCHAR(200) NOT NULL DEFAULT '', link VARCHAR(200) NOT NULL DEFAULT '',
            cta VARCHAR(60) NOT NULL DEFAULT '', active INT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0,
            created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS homepage_sections (
            id $pk, skey VARCHAR(40) NOT NULL UNIQUE, title VARCHAR(160) NOT NULL DEFAULT '',
            subtitle VARCHAR(300) NOT NULL DEFAULT '', active INT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sms_templates (
            id $pk, tkey VARCHAR(40) NOT NULL UNIQUE, body VARCHAR(300) NOT NULL DEFAULT '',
            active INT NOT NULL DEFAULT 1, updated_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sms_log (
            id $pk, phone VARCHAR(20) NOT NULL, tkey VARCHAR(40) NOT NULL DEFAULT '', body VARCHAR(400) NOT NULL DEFAULT '',
            parts INT NOT NULL DEFAULT 1, status VARCHAR(10) NOT NULL DEFAULT 'pending', kind VARCHAR(12) NOT NULL DEFAULT 'transactional',
            order_id INT NULL, customer_id INT NULL, error VARCHAR(200) NOT NULL DEFAULT '',
            created_at VARCHAR(19) NOT NULL, sent_at VARCHAR(19) NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS consents (
            id $pk, customer_id INT NOT NULL, phone VARCHAR(20) NOT NULL DEFAULT '', channel VARCHAR(12) NOT NULL DEFAULT 'sms',
            granted INT NOT NULL DEFAULT 0, source VARCHAR(20) NOT NULL DEFAULT 'checkout', created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id $pk, phone VARCHAR(20) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL DEFAULT '',
            password_hash VARCHAR(255) NOT NULL, verified_at VARCHAR(19) NULL,
            created_at VARCHAR(19) NOT NULL, updated_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS customer_addresses (
            id $pk, customer_id INT NOT NULL, label VARCHAR(40) NOT NULL DEFAULT '',
            receiver VARCHAR(120) NOT NULL DEFAULT '', phone VARCHAR(20) NOT NULL DEFAULT '',
            governorate VARCHAR(60) NOT NULL, city VARCHAR(80) NOT NULL, address VARCHAR(300) NOT NULL,
            notes VARCHAR(300) NOT NULL DEFAULT '', is_default INT NOT NULL DEFAULT 0, created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS otp_codes (
            id $pk, phone VARCHAR(20) NOT NULL, purpose VARCHAR(20) NOT NULL, code_hash VARCHAR(255) NOT NULL,
            attempts INT NOT NULL DEFAULT 0, max_attempts INT NOT NULL DEFAULT 5,
            expires_at VARCHAR(19) NOT NULL, used_at VARCHAR(19) NULL, created_at VARCHAR(19) NOT NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS otp_outbox (
            id $pk, otp_id INT NOT NULL, phone VARCHAR(20) NOT NULL, code_text VARCHAR(10) NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending', created_at VARCHAR(19) NOT NULL, sent_at VARCHAR(19) NULL
        )$engine");
        $pdo->exec("CREATE TABLE IF NOT EXISTS stock_movements (
            id $pk, product_id INT NOT NULL, variant_id INT NOT NULL DEFAULT 0, order_id INT NULL,
            kind VARCHAR(20) NOT NULL, units_delta INT NOT NULL DEFAULT 0, grams_delta INT NOT NULL DEFAULT 0,
            sealed_after INT NOT NULL DEFAULT 0, loose_after INT NOT NULL DEFAULT 0,
            note VARCHAR(200) NOT NULL DEFAULT '', created_at VARCHAR(19) NOT NULL
        )$engine");
        try {
            $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_inventory_key ON inventory (product_id, variant_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_movements_product ON stock_movements (product_id)');
        } catch (Throwable $e) {
            // الفهرس موجود
        }

        // أقسام الصفحة الرئيسية الافتراضية (نفس الشكل الحالي) + ترحيل الكوبونات لمحرك العروض
        try {
            $sections = [
                ['hero',       'كل حاجة بتاعتك وبتاعة صحابك اللي فروهم', 'أكل مختار بعناية، مستلزمات أصلية، ونصيحة من ناس بتربي حيوانات فعلًا. اطلب وادفع كاش لما تستلم.'],
                ['categories', 'بتدور على حاجة لمين؟', 'اختار نوع صاحبك اللي فرو ووصلنا للحاجات المناسبة.'],
                ['featured',   'حاجات الكل بياخدها', 'أكثر المنتجات اللي بيطلبها عملاؤنا كل أسبوع.'],
                ['deals',      'أسعار أقل، ونفس الجودة', 'عروض مختارة على حاجات بتتطلب دايمًا.'],
                ['trust',      'مش بس محل، ده حد بيفهم في اللي بتربيه', 'بنختار الأكل والمستلزمات بعناية، ونساعدك تختار الصح.'],
                ['gallery',    'حاجات بتفرّح صحابنا', 'صور من عملائنا وحيواناتهم.'],
                ['faq',        'محتاج تعرف حاجة؟', 'أشهر الأسئلة اللي بتوصلنا.'],
                ['cta',        'مش عارف تختار إيه لصاحبك اللي فرو؟', 'كلّمنا على واتساب وهنساعدك تختار.'],
            ];
            $cnt = (int)$pdo->query('SELECT COUNT(*) FROM homepage_sections')->fetchColumn();
            if ($cnt === 0) {
                $ins = $pdo->prepare('INSERT INTO homepage_sections (skey, title, subtitle, active, sort) VALUES (?,?,?,1,?)');
                foreach ($sections as $i => $row) {
                    $ins->execute([$row[0], $row[1], $row[2], $i]);
                }
            }
        } catch (Throwable $e) {
            // الجدول لسه ما اتعملش
        }
        try {
            $has = $pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
            if ((int)$has > 0) {
                $rows = $pdo->query('SELECT * FROM coupons')->fetchAll();
                $chk = $pdo->prepare('SELECT COUNT(*) FROM discounts WHERE coupon_code = ?');
                $ins = $pdo->prepare("INSERT INTO discounts (title, type, value_type, value, min_total, starts_at, ends_at, active, stackable, priority, coupon_code, max_uses, uses, created_at) VALUES (?,?,?,?,?,?,?,?,0,0,?,?,?,?)");
                foreach ($rows as $c) {
                    $chk->execute([$c['code']]);
                    if ((int)$chk->fetchColumn() > 0) {
                        continue;
                    }
                    $ins->execute([
                        'كوبون ' . $c['code'], 'cart_total', $c['type'] === 'percent' ? 'percent' : 'fixed',
                        (float)$c['value'], (float)$c['min_total'], null, $c['expires_at'] ?: null,
                        (int)$c['active'], $c['code'], (int)$c['max_uses'], (int)$c['uses'], date('Y-m-d H:i:s'),
                    ]);
                }
            }
        } catch (Throwable $e) {
            // مفيش كوبونات أو الجدول لسه ما اتعملش
        }
        try {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_discount_targets ON discount_targets (discount_id)');
            $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_discount_coupon ON discounts (coupon_code)');
        } catch (Throwable $e) {
            // الفهارس موجودة
        }

        // قوالب الرسائل الافتراضية (٧٠ حرف للجزء) + عمود حد المخزون المنخفض + أدوار المستخدمين
        try {
            $templates = [
                ['order_pending',   'جولدن بيتس: وصلنا طلبك {code} بـ {total}. هنكلمك للتأكيد.'],
                ['order_confirmed', 'جولدن بيتس: طلبك {code} اتأكد وهنبدأ التجهيز. شكرًا {name}!'],
                ['order_shipped',   'جولدن بيتس: طلبك {code} في الطريق ليك. خليك مستعد للمندوب.'],
                ['order_delivered', 'جولدن بيتس: طلبك {code} اتسلم. لو فيه أي مشكلة كلمنا.'],
                ['order_preparing', 'جولدن بيتس: بنجهز طلبك {code} دلوقتي. هيتحرك قريب.'],
                ['order_cancelled', 'جولدن بيتس: طلبك {code} اتلغى. لو ده مش صح كلمنا على واتساب.'],
            ];
            $cnt = (int)$pdo->query('SELECT COUNT(*) FROM sms_templates')->fetchColumn();
            if ($cnt === 0) {
                $ins = $pdo->prepare('INSERT INTO sms_templates (tkey, body, active, updated_at) VALUES (?,?,1,?)');
                foreach ($templates as $t) {
                    $ins->execute([$t[0], $t[1], date('Y-m-d H:i:s')]);
                }
            }
        } catch (Throwable $e) {
            // الجدول لسه ما اتعملش
        }
        try {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sms_log_status ON sms_log (status)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_consents_customer ON consents (customer_id)');
        } catch (Throwable $e) {
            // الفهارس موجودة
        }

        $add = [
            'products' => [
                'sale_mode'         => "VARCHAR(10) NOT NULL DEFAULT 'sealed'",
                'unit_weight_grams' => 'INT NOT NULL DEFAULT 0',
                'price_per_kg'      => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'min_weight_grams'  => 'INT NOT NULL DEFAULT 0',
                'weight_step_grams' => 'INT NOT NULL DEFAULT 0',
                'preset_weights'    => "VARCHAR(200) NOT NULL DEFAULT ''",
                'points_per_product' => 'INT NOT NULL DEFAULT 0',
                'low_stock_threshold' => 'INT NOT NULL DEFAULT 5',
            ],
            'product_variants' => [
                'unit_weight_grams' => 'INT NOT NULL DEFAULT 0',
                'price_per_kg'      => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                'min_weight_grams'  => 'INT NOT NULL DEFAULT 0',
                'weight_step_grams' => 'INT NOT NULL DEFAULT 0',
                'preset_weights'    => "VARCHAR(200) NOT NULL DEFAULT ''",
            ],
            'customers' => [
                'points_balance'    => 'INT NOT NULL DEFAULT 0',
                'marketing_token'   => 'VARCHAR(40) NULL',
            ],
            'admin_users' => [
                'role'              => "VARCHAR(12) NOT NULL DEFAULT 'owner'",
            ],
            'orders' => [
                'customer_id'       => 'INT NULL',
                'address_id'        => 'INT NULL',
                'address_label'     => "VARCHAR(40) NOT NULL DEFAULT ''",
            ],
            'order_items' => [
                'sell_mode'         => "VARCHAR(10) NOT NULL DEFAULT 'sealed'",
                'weight_grams'      => 'INT NOT NULL DEFAULT 0',
                'reserved_grams'    => 'INT NOT NULL DEFAULT 0',
                'reservation_state' => "VARCHAR(10) NOT NULL DEFAULT 'none'",
                'reserved_at'       => 'VARCHAR(19) NULL',
            ],
        ];
        foreach ($add as $table => $cols) {
            $existing = [];
            try {
                if ($mysql) {
                    $q = $pdo->query("SHOW COLUMNS FROM $table");
                    foreach ($q->fetchAll() as $r) {
                        $existing[] = (string)$r['Field'];
                    }
                } else {
                    $q = $pdo->query("PRAGMA table_info($table)");
                    foreach ($q->fetchAll() as $r) {
                        $existing[] = (string)$r['name'];
                    }
                }
            } catch (Throwable $e) {
                continue;
            }
            if (!$existing) {
                continue;
            }
            foreach ($cols as $col => $def) {
                if (!in_array($col, $existing, true)) {
                    try {
                        $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
                    } catch (Throwable $e) {
                        // العمود اتضاف
                    }
                }
            }
        }

        // نبني صفوف المخزون للمنتجات والمتغيرات اللي لسه مالهاش صف
        try {
            $pdo->exec('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at)
                SELECT p.id, 0, CASE WHEN p.stock > 0 THEN p.stock ELSE 0 END, CASE WHEN p.unit_weight_grams > 0 THEN p.unit_weight_grams ELSE 0 END, 0, 0, ' . $pdo->quote(date('Y-m-d H:i:s')) . '
                FROM products p WHERE NOT EXISTS (SELECT 1 FROM inventory i WHERE i.product_id = p.id AND i.variant_id = 0)');
            $pdo->exec('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at)
                SELECT v.product_id, v.id, CASE WHEN v.stock > 0 THEN v.stock ELSE 0 END, CASE WHEN v.unit_weight_grams > 0 THEN v.unit_weight_grams ELSE 0 END, 0, 0, ' . $pdo->quote(date('Y-m-d H:i:s')) . '
                FROM product_variants v WHERE NOT EXISTS (SELECT 1 FROM inventory i WHERE i.product_id = v.product_id AND i.variant_id = v.id)');
        } catch (Throwable $e) {
            // لو الفهرسة/الإدخال فشل الموقع يكمل
        }
    }

    /** الصور بقت صور حقيقية بصيغة .jpg بدل الرسومات .svg — بنرقّي أي صف قديم أوتوماتيك. */
    private static function upgradeProductImages(): void
    {
        try {
            // المسار بيختلف بين التشغيل المحلي (public/) والاستضافة المسطحة (assets/ جنب app/)
            $dir = null;
            foreach ([dirname(__DIR__) . '/public/assets/img/products/', dirname(__DIR__) . '/assets/img/products/'] as $cand) {
                if (is_dir($cand)) {
                    $dir = $cand;
                    break;
                }
            }
            if ($dir === null) {
                return;
            }
            $pdo  = self::pdo();
            $rows = $pdo->query("SELECT id, image FROM products WHERE image LIKE '%.svg'")->fetchAll();
            if (!$rows) {
                return;
            }
            $upd = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
            foreach ($rows as $r) {
                $jpg = preg_replace('/\.svg$/', '.jpg', (string)$r['image']);
                if ($jpg !== $r['image'] && is_file($dir . $jpg)) {
                    $upd->execute([$jpg, $r['id']]);
                }
            }
        } catch (Throwable $e) {
            // لو الترقية فشلت الموقع يكمل عادي
        }
    }
}
