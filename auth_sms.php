<?php
require_once __DIR__ . '/security.php';
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['ru', 'sah'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (($_SESSION['lang'] ?? 'ru') === 'sah') ? 'sah' : 'ru';
require_once __DIR__ . '/lang.php';

$returnTo = sanitize_return_url((string)($_GET['return_to'] ?? 'index.php?tab=home'));
$smsStep = $_SESSION['sms_step'] ?? 1;
$smsPendingPhone = $_SESSION['sms_pending_phone'] ?? '';
$smsDemoCode = $_SESSION['sms_demo_code'] ?? '';
$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_err'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'sah' ? 'sah' : 'ru' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход по номеру телефона (SMS) — Голос горожанина</title>
    <link rel="stylesheet" href="assets/style.css?v=2026120321">
</head>
<body class="dark-theme auth-page">
<script>
    (function(){
        if (localStorage.getItem('yakutsk_light_theme') === '1') {
            document.body.classList.remove('dark-theme');
            document.body.classList.add('light-theme');
        }
        var fs = localStorage.getItem('yakutsk_fs_level');
        if (fs === '2') document.body.classList.add('fs-2');
        if (fs === '3') document.body.classList.add('fs-3');
    })();
</script>
<div class="tricolor-bar"><span></span><span></span><span></span></div>

<header class="portal-header">
    <div class="wrap head-row">
        <a href="index.php?tab=home" class="brand">
            <img src="assets/ykt.png" alt="Герб города Якутска" width="42" height="42" class="coat-img">
            <div class="brand-text">
                <div class="brand-name">Голос горожанина</div>
                <div class="brand-sub">Вход по SMS-коду</div>
            </div>
        </a>
        <div class="header-actions">
            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="icon-btn-circle" aria-expanded="false" aria-haspopup="true" title="Настройки вида и языка" aria-label="Настройки вида и языка">
                    <span id="headerViewBadge" data-lang="<?= strtoupper($lang) ?>"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span>
                </button>
                <div class="nav-drop-menu nav-drop-right" role="menu">
                    <div class="drop-section">
                        <span class="drop-label">Размер шрифта</span>
                        <div class="font-switcher" role="group" aria-label="Размер шрифта">
                            <button type="button" class="top-btn fs-btn active" data-fs="1">А</button>
                            <button type="button" class="top-btn fs-btn" data-fs="2">А+</button>
                            <button type="button" class="top-btn fs-btn" data-fs="3">А++</button>
                        </div>
                    </div>
                    <div class="drop-section">
                        <span class="drop-label">Оформление</span>
                        <button type="button" class="top-btn btn-full active" id="btnTheme">Тёмная тема</button>
                    </div>
                    <div class="drop-section">
                        <span class="drop-label">Язык интерфейса</span>
                        <div class="lang-row">
                            <a href="?return_to=<?= urlencode($returnTo) ?>&lang=ru" class="top-btn <?= $lang === 'ru' ? 'active' : '' ?>">РУС</a>
                            <a href="?return_to=<?= urlencode($returnTo) ?>&lang=sah" class="top-btn <?= $lang === 'sah' ? 'active' : '' ?>">САХА</a>
                        </div>
                    </div>
                </div>
            </div>
            <a href="<?= htmlspecialchars($returnTo) ?>" class="nav-pill active">← Назад</a>
        </div>
    </div>
</header>

<main class="auth-shell">
    <div class="auth-card">
        <div class="auth-card-head sms-head">
            <div class="auth-badge">SMS-верификация • 1 номер = 1 голос</div>
            <h1>Вход по номеру мобильного телефона</h1>
            <p>Введите российский номер телефона для получения одноразового кода подтверждения.</p>
        </div>

        <div class="auth-card-body">
            <?php if ($flashOk): ?><div class="msg msg-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
            <?php if ($flashErr): ?><div class="msg msg-err"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

            <?php if ($smsStep === 1): ?>
                <form method="POST" action="actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_sms_code">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">

                    <div class="field">
                        <label for="smsPhone">Номер мобильного телефона ●</label>
                        <input type="tel" id="smsPhone" name="phone" class="input js-phone-mask" placeholder="+7 (914) 000-00-00" required autofocus>
                    </div>

                    <button type="submit" class="btn btn-blue btn-full">Получить SMS-код →</button>
                </form>
            <?php else: ?>
                <div class="sms-code-banner">
                    <span>Код отправлен на номер <strong><?= htmlspecialchars($smsPendingPhone) ?></strong></span>
                    <div class="sms-demo-box">Код подтверждения: <code><?= htmlspecialchars($smsDemoCode) ?></code></div>
                </div>

                <form method="POST" action="actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify_sms_code">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">

                    <div class="field">
                        <label for="smsCodeInput">Код из SMS (4 цифры) ●</label>
                        <input type="text" id="smsCodeInput" name="sms_code" class="input code-input" maxlength="6" placeholder="0000" required autofocus>
                    </div>

                    <div class="form-grid-2">
                        <div class="field">
                            <label for="smsName">Ваше имя (необязательно)</label>
                            <input type="text" id="smsName" name="full_name" class="input" placeholder="Горожанин">
                        </div>
                        <div class="field">
                            <label for="smsDist">Округ / село Якутска</label>
                            <select id="smsDist" name="district_value" class="input">
                                <?php foreach ($districts as $d): ?>
                                    <option value="<?= htmlspecialchars($d['value']) ?>"><?= htmlspecialchars($d['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-blue btn-full">Подтвердить код и войти →</button>
                </form>

                <form method="POST" action="actions.php" class="mt-12">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_sms">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
                    <button type="submit" class="btn btn-line btn-full btn-compact">Указать другой номер телефона</button>
                </form>
            <?php endif; ?>

            <div class="auth-switch-foot">
                <span>Есть подтверждённая запись Госуслуг?</span>
                <a href="auth_esia.php?return_to=<?= urlencode($returnTo) ?>">Войти через ЕСИА</a>
            </div>
        </div>
    </div>
</main>

<footer>
    <div class="wrap foot-row">
        <div><strong>Голос горожанина</strong> — Портал инициатив и голосований города Якутска</div>
        <div><a href="index.php?tab=home">На главную</a> • <a href="about.php">О портале и регламент</a></div>
    </div>
</footer>
<script src="assets/app.js?v=2026120321"></script>
</body>
</html>