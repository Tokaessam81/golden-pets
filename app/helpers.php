<?php
declare(strict_types=1);

function app_config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require BASE_PATH . '/config/config.php';
    }
    return $cfg[$key] ?? $default;
}

/** تهريب آمن لأي نص بيتطبع في الصفحة. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount): string
{
    $n = (float)$amount;
    $dec = (floor($n) == $n) ? 0 : 2;
    return number_format($n, $dec, '.', ',') . ' ج.م';
}

function url(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    return BASE_URL . $path;
}

function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/') . '?v=' . APP_VERSION;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 302);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('انتهت صلاحية الصفحة. ارجع للخلف وجرب تاني.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function remember_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

/** يرجّع القيم القديمة ويشيلها (للفورمات) */
function take_old(): array
{
    $old = $_SESSION['_old'] ?? [];
    unset($_SESSION['_old']);
    return is_array($old) ? $old : [];
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function view(string $template, array $data = [], string $layout = 'layout'): void
{
    $file = BASE_PATH . '/app/views/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $template);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    require BASE_PATH . '/app/views/' . $layout . '.php';
}

/** توحيد الحروف العربية للبحث. */
function normalize_ar(string $text): string
{
    $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text) ?? $text;
    $text = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $text);
    $text = str_replace(['ى'], 'ي', $text);
    $text = str_replace(['ة'], 'ه', $text);
    $text = str_replace(['ؤ'], 'و', $text);
    $text = str_replace(['ئ'], 'ي', $text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim(mb_strtolower($text));
}

/** رقم موبايل مصري صحيح. */
function valid_eg_phone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0020')) {
        $digits = substr($digits, 4);
    } elseif (str_starts_with($digits, '20')) {
        $digits = substr($digits, 2);
    }
    return (bool)preg_match('/^01[0125][0-9]{8}$/', $digits);
}

function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0020')) {
        $digits = '0' . substr($digits, 4);
    } elseif (str_starts_with($digits, '20')) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

function wa_link(string $text = ''): string
{
    $num = preg_replace('/\D+/', '', setting('whatsapp', '201025293240')) ?? '';
    $q = $text !== '' ? '?text=' . rawurlencode($text) : '';
    return 'https://wa.me/' . $num . $q;
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (Database::pdo()->query('SELECT skey, svalue FROM settings') as $row) {
            $cache[$row['skey']] = (string)$row['svalue'];
        }
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, string $value): void
{
    $pdo = Database::pdo();
    $st = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE skey = ?');
    $st->execute([$key]);
    if ((int)$st->fetchColumn() > 0) {
        $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ?')->execute([$value, $key]);
    } else {
        $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)')->execute([$key, $value]);
    }
}

const GOVERNORATES = [
    'المنوفية', 'القاهرة', 'الجيزة', 'القليوبية', 'الغربية', 'الشرقية', 'الدقهلية', 'البحيرة',
    'كفر الشيخ', 'دمياط', 'الإسكندرية', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف',
    'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'مطروح',
    'شمال سيناء', 'جنوب سيناء', 'الوادي الجديد',
];

function delivery_fee_for(string $governorate, float $subtotal): float
{
    $fees = ['المنوفية' => 40.0, 'القاهرة' => 60.0, 'الجيزة' => 60.0, 'القليوبية' => 60.0, 'الغربية' => 60.0, 'الإسكندرية' => 70.0];
    $fee = $fees[$governorate] ?? 75.0;
    $freeOver = (float)setting('free_delivery_over', '1500');
    if ($freeOver > 0 && $subtotal >= $freeOver) {
        return 0.0;
    }
    return $fee;
}


/** أيقونات SVG مدمجة (بدل الإيموجي عشان تظهر في كل الأجهزة). */
function ui_icon(string $name, int $size = 22): string
{
    $paths = [
        'cash'   => '<rect x="2" y="6" width="20" height="12" rx="3"/><circle cx="12" cy="12" r="3"/><path d="M6 10v4M18 10v4"/>',
        'truck'  => '<path d="M3 7h10v9H3zM13 10h4l4 3v3h-8z"/><circle cx="7" cy="18" r="1.7"/><circle cx="17" cy="18" r="1.7"/>',
        'vet'    => '<path d="M12 20s-7-4.3-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.7-7 9-7 9Z"/><path d="M12 9.5v4M10 11.5h4"/>',
        'swap'   => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
        'check'  => '<path d="m4 12 5 5L20 6"/>',
        'shield' => '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'box'    => '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'leaf'   => '<path d="M4 20c8 0 16-5 16-16C11 4 4 10 4 20Z"/><path d="M8 16c3-3 6-5 9-6"/>',
        'phone'  => '<path d="M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
    ];
    $d = $paths[$name] ?? $paths['check'];
    return '<svg class="ui-ic" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** عرض الوزن: ٢٥٠ جرام / ١.٥ كجم */
function format_grams(int $grams): string
{
    if ($grams <= 0) {
        return '٠';
    }
    if ($grams < 1000) {
        return rtrim(rtrim(number_format($grams, 0, '.', ''), '0'), '.') . ' جرام';
    }
    $kg = $grams / 1000;
    $txt = rtrim(rtrim(number_format($kg, 3, '.', ''), '0'), '.');
    return $txt . ' كجم';
}

/** تحويل وزن مكتوب بالكيلو (1.5) لجرامات صحيحة */
function weight_to_grams($value): int
{
    $kg = (float)str_replace(['٫', ','], '.', (string)$value);
    if ($kg <= 0) {
        return 0;
    }
    return (int)round($kg * 1000);
}

/** أوزان جاهزة محفوظة كنص "250,500,1000" -> مصفوفة جرامات */
function preset_weight_list($raw): array
{
    $out = [];
    foreach (explode(',', (string)$raw) as $part) {
        $g = (int)trim($part);
        if ($g > 0) {
            $out[] = $g;
        }
    }
    return array_values(array_unique($out));
}

function statuses(): array
{
    return [
        'pending'   => 'قيد المراجعة',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التحضير',
        'shipped'   => 'في الطريق',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغي',
    ];
}

function status_label(string $status): string
{
    return statuses()[$status] ?? $status;
}

function status_class(string $status): string
{
    return 'st-' . preg_replace('/[^a-z]/', '', $status);
}

function order_code(): string
{
    return 'GP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}
