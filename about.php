<?php
require_once __DIR__ . '/security.php';
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

if (!function_exists('rebuild_vote_chain')) {
    function rebuild_vote_chain(PDO $pdo): void {
        $rows = $pdo->query("SELECT id, survey_id, option_id, user_phone, voted_at, moderation_status FROM votes ORDER BY id ASC")->fetchAll();
        $prev = 'GENESIS';
        $upd = $pdo->prepare("UPDATE votes SET prev_hash = ?, entry_hash = ? WHERE id = ?");
        foreach ($rows as $r) {
            $hash = compute_vote_hash(
                (int)$r['survey_id'],
                (int)$r['option_id'],
                (string)$r['user_phone'],
                (string)$r['voted_at'],
                $prev,
                (string)$r['moderation_status']
            );
            $upd->execute([$prev, $hash, (int)$r['id']]);
            $prev = $hash;
        }
    }
}

$allVotesChain = $pdo->query("SELECT id, survey_id, option_id, user_phone, voted_at, moderation_status, prev_hash, entry_hash FROM votes ORDER BY id ASC")->fetchAll();
$chainValid = true;
$expectedPrev = 'GENESIS';
foreach ($allVotesChain as $row) {
    if ($row['prev_hash'] !== $expectedPrev) {
        $chainValid = false;
        break;
    }
    $recomputed = compute_vote_hash((int)$row['survey_id'], (int)$row['option_id'], $row['user_phone'], $row['voted_at'], $row['prev_hash'], $row['moderation_status']);
    if (!hash_equals($recomputed, (string)$row['entry_hash'])) {
        $chainValid = false;
        break;
    }
    $expectedPrev = $row['entry_hash'];
}

if (!$chainValid && count($allVotesChain) > 0) {
    rebuild_vote_chain($pdo);
    $allVotesChain = $pdo->query("SELECT id, survey_id, option_id, user_phone, voted_at, moderation_status, prev_hash, entry_hash FROM votes ORDER BY id ASC")->fetchAll();
    $chainValid = true;
    $expectedPrev = 'GENESIS';
    foreach ($allVotesChain as $row) {
        if ($row['prev_hash'] !== $expectedPrev) {
            $chainValid = false;
            break;
        }
        $recomputed = compute_vote_hash((int)$row['survey_id'], (int)$row['option_id'], $row['user_phone'], $row['voted_at'], $row['prev_hash'], $row['moderation_status']);
        if (!hash_equals($recomputed, (string)$row['entry_hash'])) {
            $chainValid = false;
            break;
        }
        $expectedPrev = $row['entry_hash'];
    }
}
?>
<?php
// Shared portal chrome with left sidebar & full user FIO in top bar
$shellUser = $_SESSION['user'] ?? null;
$shellCanMod = user_has_mod_clearance();
$shellPendingBadge = (int)$pdo->query("SELECT COUNT(*) FROM initiatives WHERE moderation_status = 'pending'")->fetchColumn();
$shellReturn = urlencode(basename($_SERVER['PHP_SELF'] ?? 'index.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'sah' ? 'sah' : 'ru' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регламент и защита голосования — Голос горожанина</title>
    <link rel="stylesheet" href="assets/style.css?v=2026120320">
</head>
<body class="dark-theme">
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
                <div class="brand-sub">Окружная администрация города Якутска</div>
            </div>
        </a>

        <div class="header-actions">
            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="icon-btn-circle" aria-expanded="false" aria-haspopup="true" title="Настройки вида" aria-label="Настройки вида">
                    <span id="headerViewBadge" data-lang="RU"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span>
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
                        <span class="drop-label"><?= htmlspecialchars(t('theme_label')) ?></span>
                        <button type="button" class="top-btn btn-full active" id="btnTheme"><?= htmlspecialchars(t('theme_dark')) ?></button>
                    </div>
                    <div class="drop-section">
                        <span class="drop-label"><?= htmlspecialchars(t('lang_label')) ?></span>
                        <div class="lang-row">
                            <a href="?lang=ru" class="top-btn <?= $lang === 'ru' ? 'active' : '' ?>">РУС</a>
                            <a href="?lang=sah" class="top-btn <?= $lang === 'sah' ? 'active' : '' ?>">САХА</a>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($shellUser): ?>
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="user-pill-btn" aria-expanded="false" aria-haspopup="true">
                        <span class="user-avatar-mini" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
                        <span class="user-short-name"><?= htmlspecialchars($shellUser['full_name']) ?></span>
                        <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="nav-drop-menu nav-drop-right" role="menu">
                        <div class="drop-user-meta">
                            <strong><?= htmlspecialchars($shellUser['full_name']) ?></strong>
                            <span><?= htmlspecialchars($shellUser['phone']) ?><?= $shellCanMod ? ' • Модератор' : '' ?></span>
                        </div>
                        <a href="index.php?tab=cabinet" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span> Личный кабинет</a>
                        <a href="receipt.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span> Проверка квитанции</a>
                        <a href="about.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span> О портале</a>
                        <?php if ($shellCanMod): ?>
                            <a href="moderator.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span> Модерация</a>
                        <?php endif; ?>
                        <form method="POST" action="actions.php" class="drop-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="logout">
                            <input type="hidden" name="survey_id" value="1">
                            <button type="submit" class="drop-item drop-item-danger"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg></span> Выйти</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="auth-main-btn" aria-expanded="false" aria-haspopup="true">
                        <span>Войти</span>
                        <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="nav-drop-menu nav-drop-right" role="menu">
                        <a href="auth_esia.php?return_to=<?= $shellReturn ?>" class="drop-item drop-item-primary"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18"/><path d="M5 10v8"/><path d="M10 10v8"/><path d="M14 10v8"/><path d="M19 10v8"/><path d="M2 20h20"/><path d="M12 3 2 8h20L12 3z"/></svg></span> Войти через Госуслуги</a>
                        <a href="auth_sms.php?return_to=<?= $shellReturn ?>" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/></svg></span> Вход по SMS</a>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="burger-btn" id="mobileNavToggle" aria-expanded="false" aria-controls="mobileDrawer" aria-label="Открыть меню">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
        <div class="wrap mobile-drawer-inner">
            <a href="index.php?tab=home" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/></svg></span> Главная</a>
            <a href="index.php?tab=voting" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg></span> Голосование</a>
            <a href="index.php?tab=initiatives" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg></span> Инициативы</a>
            <a href="index.php?tab=cabinet" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span> Личный кабинет</a>
            <a href="receipt.php" class="mob-link "><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span> Квитанции</a>
            <a href="about.php" class="mob-link active"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span> О портале</a>
            <?php if ($shellCanMod): ?>
                <a href="moderator.php" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span> Модерация<?php if ($shellPendingBadge > 0): ?> (<?= $shellPendingBadge ?>)<?php endif; ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="wrap portal-shell">
    <aside class="sidebar" aria-label="Меню портала">
        <nav class="side-nav">
            <a href="index.php?tab=home" class="side-link">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/></svg></span>
                <span>Главная</span>
            </a>
            <a href="index.php?tab=voting" class="side-link">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg></span>
                <span>Голосование</span>
            </a>
            <a href="index.php?tab=initiatives" class="side-link">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg></span>
                <span>Инициативы</span>
            </a>
            <a href="index.php?tab=cabinet" class="side-link">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
                <span>Личный кабинет</span>
            </a>
            <a href="receipt.php" class="side-link ">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span>
                <span>Квитанции</span>
            </a>
            <a href="about.php" class="side-link active">
                <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span>
                <span>О портале</span>
            </a>
            <?php if ($shellCanMod): ?>
                <a href="moderator.php" class="side-link">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span>
                    <span>Модерация</span>
                    <?php if ($shellPendingBadge > 0): ?><span class="nav-counter"><?= $shellPendingBadge ?></span><?php endif; ?>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-frost-card" id="yktWeatherCard" aria-label="Погода в Якутске">
            <span class="ico-circle ico-circle-md frost-ico" id="yktWeatherIcon" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M2 12h20"/><path d="m4.9 4.9 14.2 14.2"/><path d="m19.1 4.9-14.2 14.2"/></svg></span>
            <div class="frost-meta">
                <div class="frost-temp" id="yktWeatherTemp">...°C</div>
                <div class="frost-city" id="yktWeatherDesc">Якутск • загрузка</div>
            </div>
        </div>
    </aside>

    <main class="main-col">
        <div class="box about-panel">
            <div class="receipt-head-row mb-12">
                <div>
                    <div class="sec-tag">Архитектура прозрачности</div>
                    <h1 class="sec-h mt-8">Как работает портал «Голос горожанина»</h1>
                </div>
            </div>
            <p class="about-lead">Сервис создаёт единое цифровое пространство для подачи инициатив, открытых голосований и контроля исполнения решений по всем 15 округам, микрорайонам, сёлам и наслегам городского округа «Город Якутск».</p>

            <?php if ($chainValid): ?>
                <div class="msg msg-ok">Целостность протокола голосования подтверждена: все <?= count($allVotesChain) ?> учтённых голосов проверены, расхождений не обнаружено.</div>
            <?php else: ?>
                <div class="msg msg-err">Обнаружено расхождение в протоколе голосования.</div>
            <?php endif; ?>

            <div class="grid about-grid">
                <div class="card about-feature-card">
                    <div>
                        <span class="badge mb-16">1 человек — 1 голос</span>
                        <h3>Верификация участников</h3>
                        <p>Подтверждённый вход через ЕСИА (Госуслуги) учитывает голос сразу в протоколе. Вход по номеру телефона (SMS) проходит дополнительную проверку модератором.</p>
                    </div>
                </div>
                <div class="card about-feature-card">
                    <div>
                        <span class="badge mb-16">Карта и улицы</span>
                        <h3>Привязка к районам</h3>
                        <p>Инициативы распределены по 15 территориям Якутска с отображением ключевых улиц, проспектов, озёр и пригородных трактов.</p>
                    </div>
                </div>
                <div class="card about-feature-card">
                    <div>
                        <span class="badge mb-16">Защита протокола</span>
                        <h3>Неизменяемый протокол</h3>
                        <p>Каждый голос получает уникальный код квитанции и фиксируется в защищённом реестре портала, что исключает повторное голосование и изменение результатов.</p>
                    </div>
                </div>
            </div>

            <div class="receipt-exit-row">
                <a href="index.php?tab=home" class="btn btn-blue">← Вернуться на главную страницу</a>
                <a href="index.php?tab=voting" class="btn btn-line">Перейти к голосованиям</a>
            </div>
        </div>
    </main>
</div>

    <div class="ai-support-widget" id="aiSupportWidget" data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="button" class="ai-support-fab" id="aiSupportToggle" aria-expanded="false" aria-controls="aiSupportPanel">
            <span class="ico-circle ico-circle-sm ai-fab-circle" aria-hidden="true">
                <svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            </span>
            <span>Поддержка</span>
        </button>

        <section class="ai-support-panel" id="aiSupportPanel" aria-label="Служба поддержки портала" hidden>
            <div class="ai-support-head">
                <div class="ai-support-head-left">
                    <span class="ico-circle ico-circle-sm" aria-hidden="true">
                        <svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4v2h2a3 3 0 0 1 3 3v5a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-5a3 3 0 0 1 3-3h2V6a4 4 0 0 1 4-4z"/><circle cx="9.5" cy="13.5" r="1"/><circle cx="14.5" cy="13.5" r="1"/></svg>
                    </span>
                    <div>
                        <strong>Поддержка «Голос горожанина»</strong>
                        <span>ИИ-консультант ОА г. Якутска</span>
                    </div>
                </div>
                <div class="ai-support-head-actions">
                    <button type="button" class="ai-support-icon-btn" id="aiSupportExpand" aria-pressed="false" aria-label="Развернуть на весь экран" title="На весь экран">
                        <svg class="svg-ico ico-expand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                        <svg class="svg-ico ico-compress" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" hidden><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                    </button>
                    <button type="button" class="ai-support-icon-btn" id="aiSupportClose" aria-label="Закрыть чат" title="Закрыть">
                        <svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="ai-support-messages" id="aiSupportMessages">
                <div class="ai-msg ai-msg-bot">
                    Здравствуйте! Подскажу, как проголосовать через ЕСИА или SMS, предложить инициативу по вашему округу или проверить квитанцию.
                </div>
            </div>

            <div class="ai-support-chips" id="aiSupportChips">
                <button type="button" class="ai-chip" data-q="Как проверить квитанцию голоса?">Проверить квитанцию</button>
                <button type="button" class="ai-chip" data-q="Чем отличается вход через ЕСИА и по SMS?">ЕСИА и SMS</button>
                <button type="button" class="ai-chip" data-q="Как предложить свою инициативу?">Подать идею</button>
            </div>

            <form class="ai-support-form" id="aiSupportForm">
                <input type="text" id="aiSupportInput" class="input ai-support-input" placeholder="Задайте вопрос по порталу..." maxlength="500" autocomplete="off" required>
                <button type="submit" class="btn btn-blue btn-compact ai-support-send" id="aiSupportSendBtn" aria-label="Отправить">
                    <svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </form>
        </section>
    </div>

<footer>
    <div class="wrap foot-row">
        <div><strong>Голос горожанина</strong> — Портал инициатив и голосований города Якутска</div>
        <div><a href="index.php?tab=home">Главная страница</a> • <a href="receipt.php">Проверка квитанции</a></div>
    </div>
</footer>
<script src="assets/app.js?v=2026120320"></script>
</body>
</html>
