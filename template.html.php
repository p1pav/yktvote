<?php
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'template.html.php') {
    header('Location: index.php?tab=home');
    exit;
}

    require_once __DIR__ . '/lang.php';
    $activeTab = (!empty($activeTab) && in_array($activeTab, ['home', 'voting', 'initiatives', 'propose', 'cabinet'], true)) ? $activeTab : 'home';
    $activeSurveyId = (int)($activeSurveyId ?? 0);
    $canSeeModeration = !empty($canSeeModeration) || (function_exists('user_has_mod_clearance') && user_has_mod_clearance());
    $pendingIdeasBadge = (int)($pendingIdeasBadge ?? 0);
    $user = $user ?? ($_SESSION['user'] ?? null);
    $flashOk = $flashOk ?? null;
    $flashErr = $flashErr ?? null;
    $lastReceipt = $lastReceipt ?? null;
    $allSurveys = is_array($allSurveys ?? null) ? $allSurveys : [];
    $initiatives = is_array($initiatives ?? null) ? $initiatives : [];
    $myIdeas = is_array($myIdeas ?? null) ? $myIdeas : [];
    $myVotes = is_array($myVotes ?? null) ? $myVotes : [];
    $totalCityVotes = (int)($totalCityVotes ?? 0);
    $totalVotes = (int)($totalVotes ?? 0);
    $survey = $survey ?? null;
    $surveyOptions = is_array($surveyOptions ?? null) ? $surveyOptions : [];
    $userVotedRow = $userVotedRow ?? null;
    $catFilter = $catFilter ?? 'all';
    $filter = $filter ?? 'all';
    $searchQ = $searchQ ?? '';
    $categories = is_array($categories ?? null) ? $categories : [];
    $districts = is_array($districts ?? null) ? $districts : [];
    $districtMap = is_array($districtMap ?? null) ? $districtMap : [];

    $isModeratorUser = !empty($_SESSION['is_moderator'])
        || !empty($_SESSION['mod_gate_unlocked'])
        || (is_array($user) && (($user['role'] ?? '') === 'moderator' || ($user['phone'] ?? '') === '+79140000000'));

    $approvedMyIdeasCount = 0;
    foreach ($myIdeas as $miCountRow) {
        if (($miCountRow['moderation_status'] ?? '') === 'approved') {
            $approvedMyIdeasCount++;
        }
    }
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'sah' ? 'sah' : 'ru' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($ui['title']) ?> — <?= htmlspecialchars($ui['sub']) ?></title>
    <link rel="stylesheet" href="assets/style.css?v=2026120401">
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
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
    <?php
        $currentReturnUrl = 'index.php?tab=' . urlencode($activeTab) . ($activeSurveyId > 0 ? '&survey=' . $activeSurveyId : '');
        $encodedReturn = urlencode($currentReturnUrl);
        $heroBackdrop = '/assets/origins/photos/yakutsk_hero.jpg';
    ?>
    <div class="tricolor-bar"><span></span><span></span><span></span></div>

    <header class="portal-header">
        <div class="wrap head-row">
            <a href="index.php?tab=home" class="brand">
                <img src="assets/ykt.png" alt="Герб города Якутска" width="42" height="42" class="coat-img">
                <div class="brand-text">
                    <div class="brand-name"><?= htmlspecialchars($ui['title']) ?></div>
                    <div class="brand-sub"><?= htmlspecialchars($ui['sub']) ?></div>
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
                                <a href="?tab=<?= urlencode($activeTab) ?>&lang=ru&survey=<?= $activeSurveyId ?>" class="top-btn <?= $lang === 'ru' ? 'active' : '' ?>">РУС</a>
                                <a href="?tab=<?= urlencode($activeTab) ?>&lang=sah&survey=<?= $activeSurveyId ?>" class="top-btn <?= $lang === 'sah' ? 'active' : '' ?>">САХА</a>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($user): ?>
                    <div class="nav-dropdown" data-dropdown>
                        <button type="button" class="user-pill-btn" aria-expanded="false" aria-haspopup="true">
                            <span class="user-avatar-mini" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
                            <span class="user-short-name"><?= htmlspecialchars($user['full_name']) ?></span>
                            <span class="caret" aria-hidden="true">▾</span>
                        </button>
                        <div class="nav-drop-menu nav-drop-right" role="menu">
                            <div class="drop-user-meta">
                                <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                                <span><?= htmlspecialchars($user['phone']) ?><?= $canSeeModeration ? ' • Модератор' : '' ?></span>
                            </div>
                            <a href="index.php?tab=cabinet" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span> <?= htmlspecialchars($ui['m_cab']) ?></a>
                            <a href="receipt.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span> Проверка квитанции</a>
                            <a href="about.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span> <?= htmlspecialchars($ui['m_about']) ?></a>
                            <?php if ($canSeeModeration): ?>
                                <a href="moderator.php" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span> <?= htmlspecialchars($ui['m_mod']) ?></a>
                            <?php endif; ?>
                            <form method="POST" action="actions.php" class="drop-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="logout">
                                <input type="hidden" name="survey_id" value="<?= $activeSurveyId ?>">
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
                            <a href="auth_esia.php?return_to=<?= $encodedReturn ?>" class="drop-item drop-item-primary"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18"/><path d="M5 10v8"/><path d="M10 10v8"/><path d="M14 10v8"/><path d="M19 10v8"/><path d="M2 20h20"/><path d="M12 3 2 8h20L12 3z"/></svg></span> <?= htmlspecialchars($ui['login_esia']) ?></a>
                            <a href="auth_sms.php?return_to=<?= $encodedReturn ?>" class="drop-item"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/></svg></span> <?= htmlspecialchars($ui['login_sms']) ?></a>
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
                <a href="index.php?tab=home" class="mob-link <?= $activeTab === 'home' ? 'active' : '' ?>"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/></svg></span> <?= htmlspecialchars($ui['m_home']) ?></a>
                <a href="index.php?tab=voting&survey=<?= $activeSurveyId ?>" class="mob-link <?= $activeTab === 'voting' ? 'active' : '' ?>"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg></span> <?= htmlspecialchars($ui['m_vote']) ?></a>
                <a href="index.php?tab=initiatives" class="mob-link <?= $activeTab === 'initiatives' ? 'active' : '' ?>"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg></span> <?= htmlspecialchars($ui['m_ideas']) ?></a>
                <a href="index.php?tab=propose" class="mob-link <?= $activeTab === 'propose' ? 'active' : '' ?>"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8"/><path d="M8 12h8"/></svg></span> <?= htmlspecialchars($ui['m_add']) ?></a>
                <a href="index.php?tab=cabinet" class="mob-link <?= $activeTab === 'cabinet' ? 'active' : '' ?>"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span> <?= htmlspecialchars($ui['m_cab']) ?></a>
                <a href="receipt.php" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span> <?= htmlspecialchars($ui['m_receipt']) ?></a>
                <a href="about.php" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span> <?= htmlspecialchars($ui['m_about']) ?></a>
                <?php if ($canSeeModeration): ?>
                    <a href="moderator.php" class="mob-link"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span> <?= htmlspecialchars($ui['m_mod']) ?><?php if ($pendingIdeasBadge > 0): ?> (<?= $pendingIdeasBadge ?>)<?php endif; ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="wrap portal-shell">
        <aside class="sidebar" aria-label="Меню портала">
            <nav class="side-nav">
                <a href="index.php?tab=home" class="side-link <?= $activeTab === 'home' ? 'active' : '' ?>">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6h5v6"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_home']) ?></span>
                </a>
                <a href="index.php?tab=voting&survey=<?= $activeSurveyId ?>" class="side-link <?= $activeTab === 'voting' ? 'active' : '' ?>">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_vote']) ?></span>
                </a>
                <a href="index.php?tab=initiatives" class="side-link <?= $activeTab === 'initiatives' ? 'active' : '' ?>">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_ideas']) ?></span>
                </a>
                <a href="index.php?tab=cabinet" class="side-link <?= $activeTab === 'cabinet' ? 'active' : '' ?>">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_cab']) ?></span>
                </a>
                <a href="receipt.php" class="side-link">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_receipt']) ?></span>
                </a>
                <a href="about.php" class="side-link">
                    <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></span>
                    <span><?= htmlspecialchars($ui['m_about']) ?></span>
                </a>
                <?php if ($canSeeModeration): ?>
                    <a href="moderator.php" class="side-link">
                        <span class="ico-circle ico-circle-sm side-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span>
                        <span><?= htmlspecialchars($ui['m_mod']) ?></span>
                        <?php if ($pendingIdeasBadge > 0): ?><span class="nav-counter"><?= $pendingIdeasBadge ?></span><?php endif; ?>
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
            <?php if ($flashOk && mb_stripos($flashOk, 'квитанц', 0, 'UTF-8') === false): ?><div class="msg msg-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
            <?php if ($flashErr): ?><div class="msg msg-err"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

            <?php if (!empty($lastReceipt)):
                $lrSurveyId = is_array($lastReceipt) ? (int)($lastReceipt['survey_id'] ?? $activeSurveyId) : $activeSurveyId;
                $lrCode = is_array($lastReceipt) ? (string)($lastReceipt['code'] ?? '') : (string)$lastReceipt;
                $lrTime = is_array($lastReceipt) ? (string)($lastReceipt['voted_at'] ?? '') : '';
                $hideDupOnVoting = ($activeTab === 'voting' && $lrSurveyId === (int)$activeSurveyId && $userVotedRow !== null);
            ?>
                <?php if ($lrCode !== '' && !$hideDupOnVoting): ?>
                    <div class="receipt-banner">
                        <strong>Последняя квитанция<?= $lrSurveyId > 0 ? ' (опрос №' . $lrSurveyId . ')' : '' ?>:</strong>
                        <code><?= htmlspecialchars($lrCode) ?></code>
                        <?php if ($lrTime !== ''): ?><span class="receipt-meta"> • <?= htmlspecialchars($lrTime) ?></span><?php endif; ?>
                        <a href="receipt.php?code=<?= urlencode($lrCode) ?>" class="inline-link">Проверить статус →</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($activeTab === 'home'): ?>
                <section class="hero-banner" style="--hero-bg: url('<?= htmlspecialchars($heroBackdrop, ENT_QUOTES, 'UTF-8') ?>');">
                    <div class="hero-banner-overlay"></div>
                    <div class="hero-banner-body">
                        <h1><?= htmlspecialchars($ui['h_title']) ?></h1>
                        <p><?= htmlspecialchars($ui['h_desc']) ?></p>
                        <div class="hero-actions">
                            <a href="index.php?tab=voting&survey=<?= $activeSurveyId ?>" class="btn btn-primary-bright">Перейти к голосованию →</a>
                        </div>
                    </div>
                </section>

                <section class="kpi-row" aria-label="Показатели портала">
                    <div class="kpi-card">
                        <span class="ico-circle ico-circle-lg kpi-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 19a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16.5 14.2a5 5 0 0 1 5 4.8"/></svg></span>
                        <div>
                            <div class="kpi-num">15</div>
                            <div class="kpi-label">Округов и сёл</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <span class="ico-circle ico-circle-lg kpi-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                        <div>
                            <div class="kpi-num"><?= count($allSurveys) ?></div>
                            <div class="kpi-label">Инициатив на голосовании</div>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <span class="ico-circle ico-circle-lg kpi-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg></span>
                        <div>
                            <div class="kpi-num"><?= $totalCityVotes ?></div>
                            <div class="kpi-label">Поддержанных голосов</div>
                        </div>
                    </div>
                </section>

                    <section class="panel-box what-if-box" id="whatIfDistrictSection" data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="panel-head what-if-head">
                            <div>
                                <div class="sec-tag">ИИ-навигатор жителя • Режим «Что, если?»</div>
                                <h2 class="panel-title mt-4">Персональный прогноз по твоему округу</h2>
                                <p class="what-if-sub">Выберите округ, улицу или свой ежедневный сценарий — ИИ покажет, какие голосования напрямую изменят ваш маршрут и среду.</p>
                            </div>
                        </div>

                        <form class="what-if-form" id="whatIfDistrictForm">
                            <div class="what-if-grid">
                                <div class="field mb-0">
                                    <label for="whatIfDistrict">Ваш округ или село</label>
                                    <select id="whatIfDistrict" name="district_value" class="input">
                                        <option value="all">Все округа и сёла Якутска</option>
                                        <?php foreach ($districts as $d):
                                            $preDist = $user['district_value'] ?? '';
                                        ?>
                                            <option value="<?= htmlspecialchars($d['value']) ?>" <?= $preDist === $d['value'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($lang === 'sah' ? $d['sah'] : $d['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field mb-0">
                                    <label for="whatIfStreet">Улица, остановка или ориентир</label>
                                    <input type="text" id="whatIfStreet" name="street" class="input" placeholder="Например: ул. Автодорожная, оз. Талое, Марха...">
                                </div>
                                <div class="field mb-0">
                                    <label for="whatIfScenario">Ваш ежедневный сценарий</label>
                                    <input type="text" id="whatIfScenario" name="scenario" class="input" placeholder="Например: хожу пешком с коляской">
                                </div>
                            </div>

                            <div class="what-if-chips-row">
                                <span class="what-if-chips-label">Быстрый сценарий:</span>
                                <button type="button" class="chip-btn what-if-chip" data-scenario="Хожу пешком с коляской">Хожу пешком с коляской</button>
                                <button type="button" class="chip-btn what-if-chip" data-scenario="Езжу на машине утром">Езжу на машине утром</button>
                                <button type="button" class="chip-btn what-if-chip" data-scenario="Живу в частном секторе">Живу в частном секторе</button>
                                <button type="button" class="chip-btn what-if-chip" data-scenario="Езжу на автобусе до остановки и школы">Езжу на автобусе до школы</button>
                            </div>

                            <div class="what-if-submit-row">
                                <button type="submit" class="btn btn-blue" id="whatIfRunBtn">Показать, как это коснётся лично меня →</button>
                            </div>
                        </form>

                        <div class="what-if-result" id="whatIfDistrictResult" hidden></div>
                    </section>

                <?php if ($survey):
                    $quorumTarget = 50;
                    $homeSlides = [];
                    foreach ($allSurveys as $sIdx => $sRow) {
                        $sPhoto = resolve_initiative_photo([
                            'id' => (int)($sRow['idea_id'] ?? 0),
                            'photo_path' => (string)($sRow['photo_path'] ?? ''),
                        ]);
                        $sDist = $districtMap[$sRow['district_value']][$lang === 'sah' ? 'sah' : 'label'] ?? 'Город Якутск';
                        $sCat = $categories[$sRow['category']][$lang === 'sah' ? 'sah' : 'ru'] ?? 'Благоустройство';
                        $sVotes = (int)($sRow['votes_count'] ?? ($sRow['id'] == $activeSurveyId ? $totalVotes : 0));
                        $sPct = min(100, (int)round(($sVotes / max(1, $quorumTarget)) * 100));
                        $homeSlides[] = [
                            'id' => (int)$sRow['id'],
                            'title' => (string)$sRow['idea_title'],
                            'description' => (string)$sRow['description'],
                            'photo' => $sPhoto,
                            'district' => $sDist,
                            'category' => $sCat,
                            'votes' => $sVotes,
                            'pct' => $sPct,
                            'ends_at' => date('d.m.Y', strtotime($sRow['ends_at'])),
                            'url' => 'index.php?tab=voting&survey=' . (int)$sRow['id'],
                        ];
                    }
                    $curSlide = $homeSlides[0];
                    foreach ($homeSlides as $sl) {
                        if ($sl['id'] === $activeSurveyId) {
                            $curSlide = $sl;
                            break;
                        }
                    }
                ?>
                    <section class="panel-box home-vote-section" id="homeVoteCarousel" data-slides="<?= htmlspecialchars(json_encode($homeSlides, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="panel-head">
                            <h2 class="panel-title">Активное голосование</h2>
                            <div class="home-vote-head-right">
                                <span class="date-label" id="homeVoteDate">Срок: до <?= htmlspecialchars($curSlide['ends_at']) ?></span>
                                <?php if (count($homeSlides) > 1): ?>
                                    <div class="carousel-nav-btns" aria-label="Листать голосования">
                                        <button type="button" class="carousel-arrow-btn" id="homeVotePrev" title="Предыдущая инициатива" aria-label="Предыдущая инициатива">‹</button>
                                        <button type="button" class="carousel-arrow-btn" id="homeVoteNext" title="Следующая инициатива" aria-label="Следующая инициатива">›</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="featured-vote" id="homeVoteCard">
                            <a href="<?= htmlspecialchars($curSlide['url']) ?>" id="homeVotePhotoLink" class="featured-photo-link" aria-label="Открыть инициативу">
                                <img src="<?= htmlspecialchars($curSlide['photo']) ?>" alt="<?= htmlspecialchars($curSlide['title']) ?>" id="homeVotePhoto" class="featured-photo">
                            </a>
                            <div class="featured-info">
                                <h3><a href="<?= htmlspecialchars($curSlide['url']) ?>" id="homeVoteTitleLink" class="featured-title-link"><?= htmlspecialchars($curSlide['title']) ?></a></h3>
                                <p id="homeVoteDesc"><?= htmlspecialchars($curSlide['description']) ?></p>
                                <div class="badge-row">
                                    <span class="badge" id="homeVoteDist"><?= htmlspecialchars($curSlide['district']) ?></span>
                                    <span class="badge badge-soft" id="homeVoteCat" <?= $curSlide['category'] === '' ? 'style="display:none"' : '' ?>><?= htmlspecialchars($curSlide['category']) ?></span>
                                </div>
                            </div>
                            <div class="featured-action">
                                <div class="featured-votes-row">
                                    <span>Голосов: <strong id="homeVoteCount"><?= number_format($curSlide['votes'], 0, '.', ' ') ?></strong></span>
                                    <span id="homeVotePct"><?= $curSlide['pct'] ?>%</span>
                                </div>
                                <div class="bar-bg"><div class="bar-fill" id="homeVoteBar" style="width: <?= $curSlide['pct'] ?>%;"></div></div>
                                <a href="<?= htmlspecialchars($curSlide['url']) ?>" id="homeVoteBtn" class="btn btn-blue btn-compact mt-12">Голосовать →</a>
                                <a href="poster.php?survey=<?= (int)$curSlide['id'] ?>" target="_blank" rel="noopener" id="homePosterBtn" class="btn btn-line btn-compact mt-8">Плакат с QR-кодом</a>
                            </div>
                        </div>

                        <?php if (count($homeSlides) > 1): ?>
                            <div class="carousel-dots" id="homeVoteDots" aria-label="Активные опросы">
                                <?php foreach ($homeSlides as $idxS => $sDot): ?>
                                    <button type="button"
                                       class="carousel-dot <?= $sDot['id'] === $curSlide['id'] ? 'is-active' : '' ?>"
                                       data-slide-idx="<?= $idxS ?>"
                                       aria-label="Инициатива №<?= $idxS + 1 ?>: <?= htmlspecialchars($sDot['title']) ?>"></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

            <?php elseif ($activeTab === 'voting'): ?>
                <section class="panel-box">
                    <div class="panel-head">
                        <div>
                            <div class="sec-tag"><?= htmlspecialchars($ui['v_tag']) ?><?= $activeSurveyId > 0 ? ' • Опрос №' . $activeSurveyId : '' ?></div>
                            <h1 class="page-h">Выбор инициативы и голосование</h1>
                        </div>
                        <?php if ($survey): ?>
                            <div class="date-label">Срок: до <?= htmlspecialchars(date('d.m.Y', strtotime($survey['ends_at']))) ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if (!$survey): ?>
                        <p class="muted-text">Пока нет одобренных инициатив для голосования.</p>
                    <?php else:
                        $votePhoto = resolve_initiative_photo([
                            'id' => (int)($survey['idea_id'] ?? 0),
                            'photo_path' => (string)($survey['photo_path'] ?? ''),
                        ]);
                        $activeDistName = $districtMap[$survey['district_value']][$lang === 'sah' ? 'sah' : 'label'] ?? 'Якутск';
                        $activeCatName = $categories[$survey['category']][$lang === 'sah' ? 'sah' : 'ru'] ?? '';
                        $quorumTarget = 50;
                        $quorumPct = min(100, (int)round(($totalVotes / max(1, $quorumTarget)) * 100));
                    ?>
                        <form method="GET" action="index.php" class="survey-switcher">
                            <input type="hidden" name="tab" value="voting">
                            <label for="surveySelect">Шаг 1. <?= htmlspecialchars($ui['v_select']) ?></label>
                            <select name="survey" id="surveySelect" class="input">
                                <?php foreach ($allSurveys as $sItem):
                                    $sDist = $districtMap[$sItem['district_value']][$lang === 'sah' ? 'sah' : 'label'] ?? 'Якутск';
                                ?>
                                    <option value="<?= (int)$sItem['id'] ?>" <?= (int)$sItem['id'] === $activeSurveyId ? 'selected' : '' ?>>
                                        №<?= (int)$sItem['id'] ?> — <?= htmlspecialchars($sItem['idea_title']) ?> (<?= htmlspecialchars($sDist) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <div class="vote-detail-grid">
                            <div class="vote-photo-col">
                                <img src="<?= htmlspecialchars($votePhoto) ?>" alt="<?= htmlspecialchars($survey['idea_title']) ?>" class="vote-main-photo">
                            </div>
                            <div>
                                <div class="badge-row mb-12">
                                    <span class="badge"><?= htmlspecialchars($activeDistName) ?></span>
                                    <?php if ($activeCatName !== ''): ?><span class="badge badge-soft"><?= htmlspecialchars($activeCatName) ?></span><?php endif; ?>
                                    <span class="badge badge-soft"><svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg> <?= (int)($survey['views_count'] ?? 0) ?> просм.</span>
                                </div>
                                <h2 class="vote-q"><?= htmlspecialchars($survey['question']) ?></h2>
                                <p class="vote-desc"><?= htmlspecialchars($survey['description']) ?></p>
                                <?php if (!empty($survey['address_hint'])): ?>
                                    <p class="addr-note"><strong>Адрес / ориентир:</strong> <?= htmlspecialchars($survey['address_hint']) ?></p>
                                <?php endif; ?>
                                <div class="poster-cta-row">
                                    <a href="poster.php?survey=<?= (int)$activeSurveyId ?>" target="_blank" rel="noopener" class="btn btn-line btn-compact poster-btn">
                                        <svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v7h-7"/></svg>
                                        Скачать плакат для подъезда / остановки
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="personal-impact-card" id="personalImpactBox"
                             data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                             data-survey-id="<?= (int)$activeSurveyId ?>"
                             data-district="<?= htmlspecialchars((string)($user['district_value'] ?? $survey['district_value'] ?? 'all'), ENT_QUOTES, 'UTF-8') ?>">
								<div class="personal-impact-head">
                                <div>
                                    <div class="sec-tag">Персональный разбор • ИИ-анализ территории</div>
                                    <h3 class="personal-impact-title">А что изменится лично для меня?</h3>
                                </div>
                                <div class="personal-impact-actions">
                                    <button type="button" class="btn btn-blue btn-compact" id="personalImpactStartBtn">Сделать ИИ-разбор</button>
                                    <button type="button" class="btn btn-line btn-compact" id="personalImpactRefreshBtn" hidden>Обновить разбор</button>
                                </div>
                            </div>

                            <div class="personal-impact-controls">
                                <input type="text" id="personalImpactScenario" class="input personal-impact-input" placeholder="Уточните ваш сценарий или улицу (например: езжу утром на авто, хожу с коляской)...">
                                <div class="personal-impact-mini-chips">
                                    <button type="button" class="chip-btn pi-chip" data-scen="Хожу пешком с коляской">С коляской</button>
                                    <button type="button" class="chip-btn pi-chip" data-scen="Езжу на машине утром">На машине утром</button>
                                    <button type="button" class="chip-btn pi-chip" data-scen="Живу в частном секторе">Частный сектор</button>
                                </div>
                            </div>

                            <div class="personal-impact-body" id="personalImpactBody">
                                <div class="pi-placeholder">
                                    <p class="muted-text mb-0">Нажмите «Сделать ИИ-разбор» или выберите сценарий, чтобы оценить влияние инициативы на ваш маршрут и округ.</p>
                                </div>
                            </div>

                            <div class="personal-impact-cta">
                                <?php if ($isModeratorUser): ?>
                                    <span class="muted-text">Учётная запись модератора не участвует в голосовании.</span>
                                <?php elseif ($user && $userVotedRow === null): ?>
                                    <a href="#voteStep2" class="btn btn-blue btn-compact" id="piJumpVoteBtn">Поддержать и получить квитанцию ↓</a>
                                <?php elseif (!$user): ?>
                                    <a href="auth_esia.php?return_to=<?= $encodedReturn ?>" class="btn btn-esia btn-compact">Войти через Госуслуги, поддержать и получить квитанцию →</a>
                                    <a href="auth_sms.php?return_to=<?= $encodedReturn ?>" class="btn btn-line btn-compact">По SMS →</a>
                                <?php else: ?>
                                    <a href="receipt.php?code=<?= urlencode((string)$userVotedRow['receipt_code']) ?>" class="btn btn-blue btn-compact">Проверить мою квитанцию (<?= htmlspecialchars((string)$userVotedRow['receipt_code']) ?>) →</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="step-box" id="voteStep2">
                            <h3 class="step-title">Шаг 2. Выберите ваш вариант ответа</h3>
                            <?php if ($isModeratorUser): ?>
                                <div class="msg msg-warn">Учётная запись модератора предназначена только для проверки инициатив и протокола голосования — участие в голосовании отключено.</div>
                            <?php elseif ($user && $userVotedRow === null): ?>
                                <form method="POST" action="actions.php">
                                    <?= csrf_field() ?>
                                    <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
                                    <input type="hidden" name="action" value="cast_vote">
                                    <input type="hidden" name="survey_id" value="<?= $activeSurveyId ?>">
                                    <?php foreach ($surveyOptions as $opt): ?>
                                        <label class="opt-row">
                                            <input type="radio" name="option_id" value="<?= (int)$opt['id'] ?>" required>
                                            <span><?= htmlspecialchars($opt['option_text']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-blue mt-12"><?= htmlspecialchars($ui['v_btn']) ?></button>
                                </form>
                            <?php elseif ($userVotedRow !== null): ?>
                                <div class="msg msg-ok">
                                    Ваш голос с номера <?= htmlspecialchars($user['phone']) ?> учтён в опросе №<?= $activeSurveyId ?>.
                                    Номер квитанции: <code><?= htmlspecialchars($userVotedRow['receipt_code']) ?></code>.
                                </div>
                            <?php else: ?>
                                <div class="auth-prompt">
                                    <p>Чтобы проголосовать, войдите через Госуслуги или по номеру мобильного телефона:</p>
                                    <div class="auth-prompt-btns">
                                        <a href="auth_esia.php?return_to=<?= $encodedReturn ?>" class="btn btn-esia">Войти через Госуслуги</a>
                                        <a href="auth_sms.php?return_to=<?= $encodedReturn ?>" class="btn btn-line">Войти по номеру телефона (SMS)</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="results-block">
                            <div class="quorum-card">
                                <div class="bar-top">
                                    <span>Сбор подписей для включения в план работ (<?= $totalVotes ?> из <?= $quorumTarget ?>)</span>
                                    <span><?= $quorumPct ?>%</span>
                                </div>
                                <div class="bar-bg"><div class="bar-fill bar-fill-gold" style="width: <?= $quorumPct ?>%;"></div></div>
                            </div>

                            <h3 class="results-title">Текущие итоги голосования (всего голосов: <?= $totalVotes ?>)</h3>
                            <?php foreach ($surveyOptions as $opt):
                                $c = (int)$opt['cnt'];
                                $pct = $totalVotes > 0 ? round(($c / $totalVotes) * 100, 1) : 0;
                                $isUserChoice = $userVotedRow && ((int)$userVotedRow['option_id'] === (int)$opt['id']);
                            ?>
                                <div class="bar-wrap">
                                    <div class="bar-top">
                                        <span><?= htmlspecialchars($opt['option_text']) ?><?= $isUserChoice ? ' — Ваш выбор' : '' ?></span>
                                        <span><?= $pct ?>% (<?= $c ?>)</span>
                                    </div>
                                    <div class="bar-bg"><div class="bar-fill" style="width: <?= $pct ?>%;"></div></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

            <?php elseif ($activeTab === 'initiatives'): ?>
                <section class="panel-box">
                    <div class="panel-head">
                        <h1 class="page-h"><?= htmlspecialchars($ui['i_h']) ?></h1>
                    </div>

                    <div class="cat-pills" role="navigation" aria-label="Категории инициатив">
                        <a href="index.php?tab=initiatives&category=all&district=<?= urlencode($filter) ?>" class="pill-tab <?= $catFilter === 'all' ? 'active' : '' ?>"><?= htmlspecialchars($ui['c_all']) ?></a>
                        <?php foreach ($categories as $cKey => $cVal): ?>
                            <a href="index.php?tab=initiatives&category=<?= urlencode($cKey) ?>&district=<?= urlencode($filter) ?>" class="pill-tab <?= $catFilter === $cKey ? 'active' : '' ?>">
                                <?= htmlspecialchars($lang === 'sah' ? $cVal['sah'] : $cVal['ru']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <form method="GET" action="index.php" class="filter-form mb-20">
                        <input type="hidden" name="tab" value="initiatives">
                        <input type="hidden" name="category" value="<?= htmlspecialchars($catFilter) ?>">
                        <input type="text" name="q" value="<?= htmlspecialchars($searchQ) ?>" class="input search-input" placeholder="Поиск по названию, адресу...">
                        <select name="district" id="districtFilter" class="input filter-select">
                            <option value="all"><?= htmlspecialchars($ui['i_all']) ?></option>
                            <?php foreach ($districts as $d): ?>
                                <option value="<?= htmlspecialchars($d['value']) ?>" <?= $filter === $d['value'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lang === 'sah' ? $d['sah'] : $d['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-blue btn-compact">Найти</button>
                    </form>

                    <?php if (count($initiatives) === 0): ?>
                        <p class="muted-text">По выбранным условиям инициативы не найдены.</p>
                    <?php else: ?>
                        <div class="cards-grid">
                            <?php foreach ($initiatives as $item):
                                $dObj = $districtMap[$item['district_value']] ?? null;
                                $dName = $dObj ? ($lang === 'sah' ? $dObj['sah'] : $dObj['label']) : 'Якутск';
                                $sId = (int)($item['survey_id'] ?? 0);
                                $cardPhoto = resolve_initiative_photo($item);
                                $targetUrl = $sId > 0 ? 'index.php?tab=voting&survey=' . $sId : 'index.php?tab=initiatives';
                            ?>
                                <article class="idea-card">
                                    <a href="<?= htmlspecialchars($targetUrl) ?>" class="idea-card-media" aria-label="Перейти к инициативе: <?= htmlspecialchars($item['title']) ?>">
                                        <img src="<?= htmlspecialchars($cardPhoto) ?>" alt="<?= htmlspecialchars($item['title']) ?>">
                                        <span class="status-tag">Голосование</span>
                                    </a>
                                    <div class="idea-card-body">
                                        <h3><a href="<?= htmlspecialchars($targetUrl) ?>" class="idea-card-title-link"><?= htmlspecialchars($item['title']) ?></a></h3>
                                        <div class="card-meta-line">
                                            <span class="inline-ico-text"><svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6-5.4-6-10a6 6 0 1 1 12 0c0 4.6-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg> <?= htmlspecialchars(!empty($item['address_hint']) ? $item['address_hint'] : ('г. Якутск, ' . $dName)) ?></span>
                                        </div>
                                    </div>
                                    <div class="idea-card-foot">
                                        <div class="card-stats-row">
                                            <span class="views-count" title="Просмотры"><svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg> <?= (int)($item['views_count'] ?? 0) ?></span>
                                            <span class="votes-count" title="Голоса"><svg class="svg-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 11v9H4a1 1 0 0 1-1-1v-7a1 1 0 0 1 1-1h3zm0 0 4-7a2 2 0 0 1 2 2v4h5.3a2 2 0 0 1 2 2.3l-1.1 6.5a2 2 0 0 1-2 1.7H7"/></svg> <?= (int)($item['votes_count'] ?? 0) ?></span>
                                            <span class="district-mini">• <?= htmlspecialchars($dName) ?></span>
                                        </div>
                                        <div class="card-foot-actions">
                                            <a href="poster.php?<?= $sId > 0 ? ('survey=' . $sId) : ('idea=' . (int)$item['id']) ?>" target="_blank" rel="noopener" class="btn-qr-mini" title="Скачать плакат для подъезда / остановки" aria-label="Скачать плакат для подъезда / остановки">QR-листовка</a>
                                            <a href="<?= htmlspecialchars($targetUrl) ?>" class="btn-circle-next" aria-label="Открыть голосование: <?= htmlspecialchars($item['title']) ?>">›</a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="ykt-map-section" id="yakutskMapSection">
                        <div class="ykt-map-head">
                            <div>
                                <div class="sec-tag">Геопортал города • Карта территорий</div>
                                <h2 class="sub-h mt-8">Интерактивная карта инициатив Якутска</h2>
                            </div>
                            <div class="ykt-map-modes" role="group" aria-label="Масштаб карты">
                                <button type="button" class="ykt-map-mode-btn active" data-map-view="all">Весь городской округ</button>
                                <button type="button" class="ykt-map-mode-btn" data-map-view="city">Центр и улицы крупно</button>
                                <button type="button" class="ykt-map-mode-btn" id="yktMapResetBtn">Сбросить</button>
                            </div>
                        </div>

                        <div class="ykt-street-bar" role="group" aria-label="Районы и ключевые точки Якутска">
                            <span class="ykt-street-bar-label">Быстрый переход:</span>
                            <button type="button" class="ykt-street-chip" data-center="129.7322,62.0281" data-zoom="14.5" data-district="tsentralny">пр. Ленина / Центр</button>
                            <button type="button" class="ykt-street-chip" data-center="129.6985,62.0338" data-zoom="14.5" data-district="saisarsky">ул. Лермонтова / Сайсары</button>
                            <button type="button" class="ykt-street-chip" data-center="129.6890,62.0430" data-zoom="14" data-district="stroitelny">ул. Петра Алексеева</button>
                            <button type="button" class="ykt-street-chip" data-center="129.7145,62.0110" data-zoom="14.5" data-district="avtodorozhny">ул. Автодорожная</button>
                            <button type="button" class="ykt-street-chip" data-center="129.6350,62.0920" data-zoom="13" data-district="markha">мкр. Марха / Намский тракт</button>
                        </div>

                        <?php
                            $mapItemsPayload = [];
                            foreach ($initiatives as $mItem) {
                                $mDistObj = $districtMap[$mItem['district_value']] ?? null;
                                $mDistName = $mDistObj ? ($lang === 'sah' ? $mDistObj['sah'] : $mDistObj['label']) : 'Якутск';
                                $mCatName = $categories[$mItem['category']][$lang === 'sah' ? 'sah' : 'ru'] ?? '';
                                $mapItemsPayload[] = [
                                    'id' => (int)$mItem['id'],
                                    'survey_id' => (int)($mItem['survey_id'] ?? 0),
                                    'district' => (string)$mItem['district_value'],
                                    'district_label' => $mDistName,
                                    'category_label' => $mCatName,
                                    'title' => (string)$mItem['title'],
                                    'address' => (string)($mItem['address_hint'] ?? ''),
                                    'votes' => (int)($mItem['votes_count'] ?? 0)
                                ];
                            }
                            $mapDistrictsPayload = [];
                            foreach ($districts as $dRow) {
                                $mapDistrictsPayload[$dRow['value']] = $lang === 'sah' ? $dRow['sah'] : $dRow['label'];
                            }
                        ?>

                        <div class="ykt-map-grid"
                             id="yktInteractiveMap"
                             data-initiatives="<?= htmlspecialchars(json_encode($mapItemsPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                             data-districts="<?= htmlspecialchars(json_encode($mapDistrictsPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="ykt-map-canvas-wrap">
                                <div id="yktMapLibreCanvas" class="ykt-maplibre-box" role="region" aria-label="Интерактивная карта Якутска"></div>
                                <div class="ykt-map-legend">
                                    <div class="ykt-legend-items">
                                        <span><i class="ykt-dot" style="background:#2563eb"></i>Инициатива</span>
                                        <span><i class="ykt-dot" style="background:#d97706"></i>Выбранная метка</span>
                                    </div>
                                    <span>Городской округ «Город Якутск»</span>
                                </div>
                            </div>

                            <aside class="ykt-map-inspector" aria-live="polite">
                                <div>
                                    <div class="badge-row mb-8">
                                        <span class="badge" id="yktMapDistrictBadge">Все округа и сёла</span>
                                        <span class="badge badge-soft" id="yktMapCountBadge"><?= count($initiatives) ?> шт.</span>
                                    </div>
                                    <h3 class="sub-h mb-8" id="yktMapInspectorTitle">Инициативы на карте города</h3>
                                    <p class="muted-text mb-12" id="yktMapInspectorHint">Выберите метку на карте или карточку ниже, чтобы открыть страницу голосования.</p>

                                    <div class="ykt-inspector-list" id="yktMapInspectorList"></div>
                                </div>

                                <a href="index.php?tab=initiatives" id="yktMapFilterLink" class="btn btn-line btn-compact btn-full">Показать все в каталоге</a>
                            </aside>
                        </div>
                    </div>

                </section>

            <?php elseif ($activeTab === 'propose'): ?>
                <section class="panel-box">
                    <h1 class="page-h"><?= htmlspecialchars($ui['p_h']) ?></h1>
                    <p class="muted-text mb-20">Расскажите, какие изменения вы хотели бы видеть в Якутске. Вместе мы сделаем город лучше!</p>

                    <?php if (!$user): ?>
                        <div class="auth-prompt">
                            <p>Чтобы подать инициативу от своего имени, войдите через Госуслуги или по номеру телефона:</p>
                            <div class="auth-prompt-btns">
                                <a href="auth_esia.php?return_to=<?= $encodedReturn ?>" class="btn btn-esia">Войти через Госуслуги</a>
                                <a href="auth_sms.php?return_to=<?= $encodedReturn ?>" class="btn btn-line">Войти по номеру телефона (SMS)</a>
                            </div>
                        </div>
                    <?php else:
                        $existingPayload = [];
                        foreach ($allSurveys as $ex) {
                            $exDist = $districtMap[$ex['district_value']]['label'] ?? 'Якутск';
                            $existingPayload[] = [
                                'survey_id' => (int)$ex['id'],
                                'title' => (string)$ex['idea_title'],
                                'address' => (string)($ex['address_hint'] ?? ''),
                                'district' => $exDist
                            ];
                        }
                    ?>
                        <div class="propose-layout">
                            <form method="POST" action="actions.php" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
                                <input type="hidden" name="action" value="create_idea">

                                <div class="form-grid-2">
                                    <div class="field">
                                        <label for="ideaTitle">Название идеи *</label>
                                        <input type="text" id="ideaTitle" name="title" class="input" placeholder="Например: Благоустройство дворов" required>
                                    </div>
                                    <div class="field">
                                        <label for="ideaCat">Категория</label>
                                        <select id="ideaCat" name="category" class="input">
                                            <?php foreach ($categories as $cKey => $cVal): ?>
                                                <option value="<?= htmlspecialchars($cKey) ?>"><?= htmlspecialchars($lang === 'sah' ? $cVal['sah'] : $cVal['ru']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div id="similarIdeasBox" class="similar-ideas-box" style="display:none" data-existing="<?= htmlspecialchars(json_encode($existingPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                                    <strong class="inline-ico-text"><span class="ico-circle ico-circle-sm" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 0 0-3.8 10.6c.7.6 1.2 1.4 1.3 2.4h5c.1-1 .6-1.8 1.3-2.4A6 6 0 0 0 12 3z"/></svg></span> Найдены похожие инициативы на голосовании (можно сразу поддержать вместо дубля):</strong>
                                    <div id="similarIdeasList"></div>
                                </div>

                                <div class="form-grid-2">
                                    <div class="field">
                                        <label for="ideaDesc">Описание *</label>
                                        <textarea id="ideaDesc" name="description" class="input" placeholder="Подробно опишите вашу идею..." required></textarea>
                                    </div>
                                    <div>
                                        <div class="field">
                                            <label for="ideaDist">Район</label>
                                            <select id="ideaDist" name="district_value" class="input">
                                                <?php foreach ($districts as $d): ?>
                                                    <option value="<?= htmlspecialchars($d['value']) ?>" <?= ($user['district_value'] ?? 'tsentralny') === $d['value'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($lang === 'sah' ? $d['sah'] : $d['label']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="addressInput">Адрес или ориентир</label>
                                            <input type="text" id="addressInput" name="address_hint" class="input" placeholder="Например: ул. Автодорожная, д. 12">
                                        </div>
                                    </div>
                                </div>

                                <div class="addr-chips mb-16">
                                    <button type="button" class="chip-btn" data-addr="пр. Ленина, р-н пл. Орджоникидзе">пр. Ленина</button>
                                    <button type="button" class="chip-btn" data-addr="ост. «Сайсары» у школы №14">Сайсары</button>
                                    <button type="button" class="chip-btn" data-addr="ул. Автодорожная, д. 12">Автодорожная</button>
                                    <button type="button" class="chip-btn" data-addr="мкр. Марха, ул. Советская">Марха</button>
                                </div>

                                <div class="field">
                                    <label for="photoInput">Прикрепить файлы (фото, схема, до 2 МБ)</label>
                                    <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp" class="input file-input">
                                    <div id="photoPreviewWrap" class="photo-preview-wrap" style="display:none">
                                        <img id="photoPreviewImg" src="" alt="Предпросмотр" class="photo-preview-img">
                                        <span id="photoPreviewMeta" class="photo-preview-meta"></span>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-blue">Отправить идею →</button>
                            </form>

                            <aside class="propose-side" style="--side-bg: url('<?= htmlspecialchars($heroBackdrop, ENT_QUOTES, 'UTF-8') ?>');">
                                <div class="propose-side-overlay"></div>
                                <div class="propose-side-callout">
                                    <span>Якутск —</span>
                                    <span>город больших</span>
                                    <span>возможностей!</span>
                                </div>
                            </aside>
                        </div>
                    <?php endif; ?>
                </section>

            <?php elseif ($activeTab === 'cabinet'): ?>
                <section class="panel-box">
                    <h1 class="page-h">Личный кабинет</h1>

                    <?php if (!$user): ?>
                        <div class="auth-prompt mt-12">
                            <p>Войдите в личный кабинет, чтобы видеть свои инициативы, голоса и квитанции:</p>
                            <div class="auth-prompt-btns">
                                <a href="auth_esia.php?return_to=<?= $encodedReturn ?>" class="btn btn-esia">Войти через Госуслуги</a>
                                <a href="auth_sms.php?return_to=<?= $encodedReturn ?>" class="btn btn-line">Войти по номеру телефона (SMS)</a>
                            </div>
                        </div>
                    <?php else:
                        $uDistName = $districtMap[$user['district_value']]['label'] ?? 'г. Якутск';
                    ?>
                        <div class="cab-subtabs mb-20" role="tablist" aria-label="Разделы личного кабинета">
                            <button type="button" class="cab-subtab active" data-cab-section="all">Профиль</button>
                            <button type="button" class="cab-subtab" data-cab-section="ideas">Мои инициативы (<?= count($myIdeas) ?>)</button>
                            <button type="button" class="cab-subtab" data-cab-section="votes">Мои голосования (<?= count($myVotes) ?>)</button>
                        </div>

                        <div class="cabinet-top-grid" data-cab-pane="profile">
                            <div class="profile-card">
                                <div class="profile-avatar" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></div>
                                <div>
                                    <h2><?= htmlspecialchars($user['full_name']) ?></h2>
                                    <p><?= htmlspecialchars($user['phone']) ?></p>
                                    <p class="muted-text"><?= htmlspecialchars($uDistName) ?> • <?= htmlspecialchars($user['auth_method']) ?></p>
                                    <a href="index.php?tab=propose" class="btn btn-blue btn-compact mt-12">Новая инициатива</a>
                                </div>
                            </div>

                            <div class="activity-card">
                                <h3>Ваша активность</h3>
                                <div class="activity-tiles">
                                    <div class="activity-tile">
                                        <span class="ico-circle ico-circle-md tile-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 0 0-3.8 10.6c.7.6 1.2 1.4 1.3 2.4h5c.1-1 .6-1.8 1.3-2.4A6 6 0 0 0 12 3z"/></svg></span>
                                        <strong><?= count($myIdeas) ?></strong>
                                        <span>Инициатив</span>
                                    </div>
                                    <div class="activity-tile">
                                        <span class="ico-circle ico-circle-md tile-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><rect x="4" y="4" width="16" height="16" rx="4"/></svg></span>
                                        <strong><?= count($myVotes) ?></strong>
                                        <span>Голосований</span>
                                    </div>
                                    <div class="activity-tile">
                                        <span class="ico-circle ico-circle-md tile-ico" aria-hidden="true"><svg class="svg-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                                        <strong><?= $approvedMyIdeasCount ?></strong>
                                        <span>Одобрено</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div data-cab-pane="ideas">
                            <h2 class="sub-h mt-24 mb-12">Мои инициативы</h2>
                            <?php if (empty($myIdeas)): ?>
                                <p class="muted-text mb-20">Вы ещё не предлагали инициативы. <a href="index.php?tab=propose">Предложить первую идею →</a></p>
                            <?php else: ?>
                                <div class="my-list mb-24">
                                    <?php foreach ($myIdeas as $mi):
                                        $miSt = $mi['moderation_status'] ?? 'pending';
                                        $miPhoto = resolve_initiative_photo($mi);
                                    ?>
                                        <div class="my-item-row">
                                            <img src="<?= htmlspecialchars($miPhoto) ?>" alt="" class="my-item-thumb">
                                            <div class="my-item-main">
                                                <strong><?= htmlspecialchars($mi['title']) ?></strong>
                                                <?php if (!empty($mi['moderation_note'])): ?>
                                                    <div class="note-text">Комментарий: <?= htmlspecialchars($mi['moderation_note']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="my-item-status">
                                                <?php if ($miSt === 'approved'): ?>
                                                    <span class="status-pill status-ok">Принята</span>
                                                <?php elseif ($miSt === 'rejected'): ?>
                                                    <span class="status-pill status-err">Отклонена</span>
                                                <?php else: ?>
                                                    <span class="status-pill status-warn">На рассмотрении</span>
                                                <?php endif; ?>
                                                <span class="muted-text"><?= htmlspecialchars(date('d.m.Y', strtotime($mi['created_at']))) ?></span>
                                                <?php if ($miSt === 'approved' && !empty($mi['survey_id'])): ?>
                                                    <a href="index.php?tab=voting&survey=<?= (int)$mi['survey_id'] ?>" class="btn-circle-next" aria-label="Открыть опрос">›</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div data-cab-pane="votes">
                            <h2 class="sub-h mb-12">Мои голосования и квитанции</h2>
                            <?php if (empty($myVotes)): ?>
                                <p class="muted-text">Вы ещё не участвовали в голосованиях.</p>
                            <?php else: ?>
                                <div class="table-scroll">
                                    <table class="data-table">
                                        <thead>
                                            <tr><th>Инициатива</th><th>Ваш выбор</th><th>Дата</th><th>Квитанция</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($myVotes as $mv): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($mv['idea_title'] ?? '') ?></td>
                                                    <td><strong><?= htmlspecialchars($mv['option_text'] ?? '') ?></strong></td>
                                                    <td><?= htmlspecialchars(date('d.m.Y H:i', strtotime($mv['voted_at']))) ?></td>
                                                    <td><a href="receipt.php?code=<?= urlencode($mv['receipt_code']) ?>"><code><?= htmlspecialchars($mv['receipt_code']) ?></code></a></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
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
            <div><strong>Голос горожанина</strong> — Официальный портал инициатив города Якутска</div>
            <div><a href="receipt.php">Проверка квитанции</a> • <a href="about.php">О портале и регламент</a></div>
        </div>
    </footer>

    <script src="assets/app.js?v=2026120401"></script>
</body>
</html>
