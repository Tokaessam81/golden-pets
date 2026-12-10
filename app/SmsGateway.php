<?php
declare(strict_types=1);

/** طبقة إرسال الأكواد: تبدأ بالمانوال (واجهة في اللوحة + لينك واتساب) وتتبدل بمزود حقيقي بعدين. */
interface SmsGateway
{
    public function name(): string;
    public function sendOtp(string $phone, string $code, string $purpose, ?int $otpId = null): bool;
}

/** المانوال: الكود بيتسجل في طابور اللوحة، والأدمن يبعته واتساب بضغطة. */
final class ManualWhatsAppGateway implements SmsGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function sendOtp(string $phone, string $code, string $purpose, ?int $otpId = null): bool
    {
        if ($otpId === null) {
            return false;
        }
        Database::pdo()->prepare('INSERT INTO otp_outbox (otp_id, phone, code_text, status, created_at) VALUES (?,?,?,?,?)')
            ->execute([$otpId, $phone, $code, 'pending', date('Y-m-d H:i:s')]);
        return true;
    }
}

/**
 * مزود SMS حقيقي (Twilio / Infobip / فودافون). جاهز للتوصيل:
 * عرّف SMS_API_KEY و SMS_SENDER_ID في البيئة واملا جسم الطلب، وبعدين غيّر إعداد sms_gateway لـ http.
 */
final class HttpSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'http';
    }

    public function sendOtp(string $phone, string $code, string $purpose, ?int $otpId = null): bool
    {
        $key = getenv('SMS_API_KEY') ?: '';
        $sender = getenv('SMS_SENDER_ID') ?: '';
        if ($key === '' || $sender === '') {
            return false; // المزود مش متظبط — الفلو بيكمل بالمانوال
        }
        $text = 'كود التحقق بتاع جولدن بيتس: ' . $code;
        $ch = curl_init(getenv('SMS_API_URL') ?: 'https://api.sms-provider.example/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['to' => $phone, 'from' => $sender, 'message' => $text], JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $okCode = (int)(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);
        return $res !== false && $okCode >= 200 && $okCode < 300;
    }
}

function sms_gateway(): SmsGateway
{
    $name = setting('sms_gateway', 'manual');
    return $name === 'http' ? new HttpSmsGateway() : new ManualWhatsAppGateway();
}
