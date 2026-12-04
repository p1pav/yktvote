<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?tab=home');
    exit;
}

verify_csrf();

// Honeypot проверка
if (!empty($_POST['website_hp'])) {
    header('Location: index.php?tab=home');
    exit;
}

$action = (string)($_POST['action'] ?? '');
$returnTo = sanitize_return_url((string)($_POST['return_to'] ?? 'index.php?tab=home'));

if ($action === 'logout') {
    unset($_SESSION['user'], $_SESSION['is_moderator'], $_SESSION['mod_gate_unlocked']);
    $_SESSION['flash_ok'] = 'Вы вышли из учётной записи.';
    header('Location: index.php?tab=home');
    exit;
}

if ($action === 'login_esia') {
    $fullName = clean_text((string)($_POST['full_name'] ?? ''), 120);
    $phone = normalize_ru_phone((string)($_POST['phone'] ?? ''));
    $dist = (string)($_POST['district_value'] ?? 'tsentralny');
    if (!isset($districtMap[$dist])) {
        $dist = 'tsentralny';
    }
    if ($fullName === '' || $phone === null) {
        $_SESSION['flash_err'] = 'Укажите корректные ФИО и российский номер телефона.';
        header('Location: auth_esia.php?return_to=' . urlencode($returnTo));
        exit;
    }

    $now = date('Y-m-d H:i:s');
    $st = $pdo->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
    $st->execute([$phone]);
    $existing = $st->fetch();
    if ($existing) {
        $pdo->prepare("UPDATE users SET full_name = ?, district_value = ?, auth_method = 'ЕСИА', verified_status = 'verified' WHERE phone = ?")
            ->execute([$fullName, $dist, $phone]);
    } else {
        $pdo->prepare("INSERT INTO users (full_name, phone, district_value, auth_method, verified_status, created_at) VALUES (?, ?, ?, 'ЕСИА', 'verified', ?)")
            ->execute([$fullName, $phone, $dist, $now]);
    }

    $isMod = ($phone === '+79140000000');
    $_SESSION['user'] = [
        'full_name' => $fullName,
        'phone' => $phone,
        'district_value' => $dist,
        'auth_method' => 'ЕСИА (подтверждён)',
        'role' => $isMod ? 'moderator' : 'citizen',
    ];
    if ($isMod) {
        $_SESSION['mod_gate_unlocked'] = true;
    }
    audit_log($pdo, 'login_esia', $phone, "Вход через ЕСИА: {$fullName}");
    $_SESSION['flash_ok'] = "Вы вошли через ЕСИА как {$fullName}.";
    header('Location: ' . ($isMod ? 'moderator.php' : $returnTo));
    exit;
}

if ($action === 'send_sms_code') {
    $phone = normalize_ru_phone((string)($_POST['phone'] ?? ''));
    if ($phone === null) {
        $_SESSION['flash_err'] = 'Введите корректный номер телефона в формате +7 (9XX) XXX-XX-XX.';
        header('Location: auth_sms.php?return_to=' . urlencode($returnTo));
        exit;
    }
    $code = (string)random_int(1000, 9999);
    $_SESSION['sms_step'] = 2;
    $_SESSION['sms_pending_phone'] = $phone;
    $_SESSION['sms_demo_code'] = $code;
    $_SESSION['flash_ok'] = 'Одноразовый SMS-код сформирован.';
    header('Location: auth_sms.php?return_to=' . urlencode($returnTo));
    exit;
}

if ($action === 'reset_sms') {
    unset($_SESSION['sms_step'], $_SESSION['sms_pending_phone'], $_SESSION['sms_demo_code']);
    header('Location: auth_sms.php?return_to=' . urlencode($returnTo));
    exit;
}

if ($action === 'verify_sms_code') {
    $entered = trim((string)($_POST['sms_code'] ?? ''));
    $expected = (string)($_SESSION['sms_demo_code'] ?? '');
    $phone = (string)($_SESSION['sms_pending_phone'] ?? '');
    if ($phone === '' || $expected === '' || !hash_equals($expected, $entered)) {
        $_SESSION['flash_err'] = 'Неверный код подтверждения из SMS.';
        header('Location: auth_sms.php?return_to=' . urlencode($returnTo));
        exit;
    }
    $fullName = clean_text((string)($_POST['full_name'] ?? ''), 120);
    if ($fullName === '') {
        $fullName = 'Житель Якутска (' . substr($phone, -4) . ')';
    }
    $dist = (string)($_POST['district_value'] ?? 'tsentralny');
    if (!isset($districtMap[$dist])) {
        $dist = 'tsentralny';
    }
    $now = date('Y-m-d H:i:s');
    $st = $pdo->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
    $st->execute([$phone]);
    if (!$st->fetch()) {
        $pdo->prepare("INSERT INTO users (full_name, phone, district_value, auth_method, verified_status, created_at) VALUES (?, ?, ?, 'SMS', 'pending', ?)")
            ->execute([$fullName, $phone, $dist, $now]);
    }

    unset($_SESSION['sms_step'], $_SESSION['sms_pending_phone'], $_SESSION['sms_demo_code']);
    $_SESSION['user'] = [
        'full_name' => $fullName,
        'phone' => $phone,
        'district_value' => $dist,
        'auth_method' => 'SMS-код',
        'role' => 'citizen',
    ];
    audit_log($pdo, 'login_sms', $phone, "Вход по SMS: {$fullName}");
    $_SESSION['flash_ok'] = 'Телефон подтверждён. Вы вошли на портал.';
    header('Location: ' . $returnTo);
    exit;
}

if ($action === 'cast_vote') {
    $user = $_SESSION['user'] ?? null;
    $surveyId = (int)($_POST['survey_id'] ?? 0);
    $optionId = (int)($_POST['option_id'] ?? 0);
    if (!$user || empty($user['phone'])) {
        $_SESSION['flash_err'] = 'Для участия в голосовании необходимо авторизоваться.';
        header('Location: index.php?tab=voting&survey=' . $surveyId);
        exit;
    }

    $optCheck = $pdo->prepare("SELECT id FROM survey_options WHERE id = ? AND survey_id = ? LIMIT 1");
    $optCheck->execute([$optionId, $surveyId]);
    if (!$optCheck->fetch()) {
        $_SESSION['flash_err'] = 'Выбран некорректный вариант ответа.';
        header('Location: index.php?tab=voting&survey=' . $surveyId);
        exit;
    }

    $dupCheck = $pdo->prepare("SELECT receipt_code FROM votes WHERE survey_id = ? AND user_phone = ? LIMIT 1");
    $dupCheck->execute([$surveyId, $user['phone']]);
    if ($dup = $dupCheck->fetch()) {
        $_SESSION['flash_err'] = 'Вы уже голосовали в этом опросе. Квитанция: ' . $dup['receipt_code'];
        header('Location: index.php?tab=voting&survey=' . $surveyId);
        exit;
    }

    $isEsia = str_starts_with((string)($user['auth_method'] ?? ''), 'ЕСИА');
    $modStatus = $isEsia ? 'approved' : 'pending';
    $receiptCode = strtoupper(bin2hex(random_bytes(6)));
    $votedAt = date('Y-m-d H:i:s');

    $lastHash = (string)($pdo->query("SELECT entry_hash FROM votes ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 'GENESIS');
    $entryHash = compute_vote_hash($surveyId, $optionId, (string)$user['phone'], $votedAt, $lastHash, $modStatus);

    $ins = $pdo->prepare("INSERT INTO votes (survey_id, option_id, user_phone, receipt_code, moderation_status, voted_at, prev_hash, entry_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$surveyId, $optionId, $user['phone'], $receiptCode, $modStatus, $votedAt, $lastHash, $entryHash]);

    audit_log($pdo, 'cast_vote', (string)$user['phone'], "Голос в опросе №{$surveyId}, квитанция {$receiptCode} ({$modStatus})");
    $_SESSION['last_receipt'] = [
        'survey_id' => $surveyId,
        'code' => $receiptCode,
        'voted_at' => $votedAt,
    ];
    $_SESSION['flash_ok'] = $isEsia
        ? "Ваш голос учтён в протоколе! Код квитанции: {$receiptCode}"
        : "Голос принят и направлен на проверку модератору. Код квитанции: {$receiptCode}";
    header('Location: index.php?tab=voting&survey=' . $surveyId);
    exit;
}

if ($action === 'create_idea') {
    $user = $_SESSION['user'] ?? null;
    if (!$user || empty($user['phone'])) {
        $_SESSION['flash_err'] = 'Войдите на портал, чтобы предложить инициативу.';
        header('Location: index.php?tab=propose');
        exit;
    }

    $title = clean_text((string)($_POST['title'] ?? ''), 160);
    $desc = clean_text((string)($_POST['description'] ?? ''), 1500);
    $cat = (string)($_POST['category'] ?? 'improvement');
    if (!isset($categories[$cat])) {
        $cat = 'improvement';
    }
    $dist = (string)($_POST['district_value'] ?? 'tsentralny');
    if (!isset($districtMap[$dist])) {
        $dist = 'tsentralny';
    }
    $addr = clean_text((string)($_POST['address_hint'] ?? ''), 180);

    if ($title === '' || $desc === '') {
        $_SESSION['flash_err'] = 'Заполните название и описание инициативы.';
        header('Location: index.php?tab=propose');
        exit;
    }

    $now = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO initiatives (title, description, category, district_value, address_hint, photo_path, author_name, author_phone, moderation_status, moderation_note, created_at) VALUES (?, ?, ?, ?, ?, '', ?, ?, 'pending', '', ?)")
        ->execute([$title, $desc, $cat, $dist, $addr, $user['full_name'], $user['phone'], $now]);
    $ideaId = (int)$pdo->lastInsertId();

    $photoPath = '';
    if ($ideaId > 0 && !empty($_FILES['photo']['tmp_name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $size = (int)($_FILES['photo']['size'] ?? 0);
        if ($size > 0 && $size <= 2 * 1024 * 1024) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['photo']['tmp_name']);
            $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (isset($extMap[$mime])) {
                $fname = 'idea_' . $ideaId . '.' . $extMap[$mime];
                $dest = __DIR__ . '/uploads/' . $fname;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photoPath = 'uploads/' . $fname;
                    $pdo->prepare("UPDATE initiatives SET photo_path = ? WHERE id = ?")->execute([$photoPath, $ideaId]);
                }
            }
        }
    }

    $endsAt = date('Y-m-d 23:59:59', strtotime('+14 days'));
    $pdo->prepare("INSERT INTO surveys (idea_id, question, ends_at, is_active) VALUES (?, ?, ?, 1)")
        ->execute([$ideaId, "Поддерживаете ли вы инициативу: «{$title}»?", $endsAt]);
    $surveyId = (int)$pdo->lastInsertId();

    $oIns = $pdo->prepare("INSERT INTO survey_options (survey_id, option_text) VALUES (?, ?)");
    $oIns->execute([$surveyId, 'Поддерживаю']);
    $oIns->execute([$surveyId, 'Не поддерживаю']);

    audit_log($pdo, 'create_idea', (string)$user['phone'], "Создана инициатива №{$ideaId}: {$title}");
    $_SESSION['flash_ok'] = 'Инициатива отправлена на модерацию. После проверки она появится в общем голосовании.';
    header('Location: index.php?tab=cabinet');
    exit;
}

header('Location: index.php?tab=home');
exit;
