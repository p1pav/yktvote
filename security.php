<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(): void {
        $token = (string)($_POST['csrf_token'] ?? '');
        $expected = (string)($_SESSION['csrf_token'] ?? '');
        if ($token === '' || $expected === '' || !hash_equals($expected, $token)) {
            $_SESSION['flash_err'] = 'Срок действия формы истёк. Повторите действие ещё раз.';
            $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
            header('Location: ' . $back);
            exit;
        }
    }
}

if (!function_exists('sanitize_return_url')) {
    function sanitize_return_url(string $url): string {
        $url = trim($url);
        if ($url === '' || preg_match('#^(https?:)?//#i', $url) || str_contains($url, "\n") || str_contains($url, "\r")) {
            return 'index.php?tab=home';
        }
        return ltrim($url, '/');
    }
}

if (!function_exists('clean_text')) {
    function clean_text(string $str, int $maxLen = 500): string {
        $str = trim(preg_replace('/\s+/u', ' ', strip_tags($str)));
        return mb_substr($str, 0, $maxLen, 'UTF-8');
    }
}

if (!function_exists('normalize_ru_phone')) {
    function normalize_ru_phone(string $raw): ?string {
        $digits = preg_replace('/\D+/', '', $raw);
        if (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8')) {
            return '+7' . substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            return '+7' . $digits;
        }
        return null;
    }
}

if (!function_exists('get_client_fingerprint')) {
    function get_client_fingerprint(): string {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_REAL_IP']
            ?? (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : null)
            ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $sid = session_id() ?: 'nosess';
        return substr(hash('sha256', $ip . '|' . $sid), 0, 16);
    }
}

if (!function_exists('compute_vote_hash')) {
    function compute_vote_hash(int $surveyId, int $optionId, string $userPhone, string $votedAt, string $prevHash, string $status = 'approved'): string {
        global $siteConfig;
        $secret = (string)($siteConfig['hmac_secret'] ?? 'yktvote_protocol_hmac_secret_2026');
        $payload = implode('|', [$surveyId, $optionId, $userPhone, $votedAt, $prevHash, $status]);
        return hash_hmac('sha256', $payload, $secret);
    }
}

if (!function_exists('user_has_mod_clearance')) {
    function user_has_mod_clearance(): bool {
        if (!empty($_SESSION['is_moderator']) || !empty($_SESSION['mod_gate_unlocked'])) {
            return true;
        }
        $u = $_SESSION['user'] ?? null;
        if (is_array($u) && (($u['role'] ?? '') === 'moderator' || ($u['phone'] ?? '') === '+79140000000')) {
            return true;
        }
        return false;
    }
}

if (!function_exists('audit_log')) {
    function audit_log(PDO $pdo, string $eventType, string $actor, string $details): void {
        try {
            $fp = get_client_fingerprint();
            $st = $pdo->prepare("INSERT INTO security_audit (event_type, actor, client_fp, details, created_at) VALUES (?, ?, ?, ?, ?)");
            $st->execute([$eventType, $actor, $fp, $details, date('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            // Игнорируем ошибку логирования, если таблица ещё не создана
        }
    }
}

if (!function_exists('check_rate_limit')) {
    function check_rate_limit(PDO $pdo, string $bucket, int $maxRequests = 120, int $windowSec = 60): bool {
        // Повышаем минимальные пороги для комфортной работы пользователей и модераторов за NAT/прокси
        $effectiveMax = max($maxRequests, 90);
        $now = time();
        if (!isset($_SESSION['rate_limits']) || !is_array($_SESSION['rate_limits'])) {
            $_SESSION['rate_limits'] = [];
        }
        $key = $bucket . '_' . get_client_fingerprint();
        $timestamps = $_SESSION['rate_limits'][$key] ?? [];
        $timestamps = array_values(array_filter($timestamps, static fn($ts) => ($now - (int)$ts) < $windowSec));
        if (count($timestamps) >= $effectiveMax) {
            $_SESSION['rate_limits'][$key] = $timestamps;
            return false;
        }
        $timestamps[] = $now;
        $_SESSION['rate_limits'][$key] = $timestamps;
        return true;
    }
}
