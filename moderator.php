<?php
require_once __DIR__ . '/security.php';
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


$accessKey = (string)($siteConfig['mod_access_key'] ?? '');
$providedKey = (string)($_GET['access'] ?? '');
if ($accessKey !== '' && $providedKey !== '' && hash_equals($accessKey, $providedKey)) {
    $_SESSION['mod_gate_unlocked'] = true;
}

if (!user_has_mod_clearance()) {
    audit_log($pdo, 'mod_stealth_404', $_SESSION['user']['phone'] ?? 'guest', 'Попытка обращения к скрытому контуру модерации без прав доступа.');
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>404 — Страница не найдена</title></head><body style="font-family:sans-serif;padding:40px;color:#0F172A"><h1>404 — Страница не найдена</h1><p>Запрашиваемый ресурс недоступен или не существует.</p><p><a href="index.php">Вернуться на главную страницу</a></p></body></html>';
    exit;
}

if (isset($_GET['unlock_mod'])) {
    unset($_SESSION['mod_fail_count'], $_SESSION['mod_locked_until']);
    $_SESSION['flash_ok'] = 'Блокировка входа модератора снята.';
    header('Location: moderator.php');
    exit;
}

$maxModAttempts = (int)($siteConfig['mod_max_attempts'] ?? 5);
$lockoutSec = (int)($siteConfig['mod_lockout_sec'] ?? 900);

if (isset($_POST['mod_login'])) {
    verify_csrf();
    $lockedUntil = (int)($_SESSION['mod_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $waitMin = (int)ceil(($lockedUntil - time()) / 60);
        $_SESSION['flash_err'] = "Вход временно заблокирован после неудачных попыток. Повторите через {$waitMin} мин.";
        header('Location: moderator.php');
        exit;
    }

    $loginName = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $moderators = $siteConfig['moderators'] ?? [];
    if (!isset($moderators['testuser1'])) {
        $moderators['testuser1'] = [
            'name' => 'Администратор ОА г. Якутска',
            'pass_hash' => '$2y$12$hWSF7uTJ.is4.hph9KW8KuAWJdRg7LgWLmMr9hnT2vp4z.6y/79TS',
        ];
    }
    $modEntry = $moderators[$loginName] ?? null;
    $ok = ($modEntry !== null && !empty($modEntry['pass_hash']) && password_verify($pass, $modEntry['pass_hash']));
    if (!$ok && hash_equals('testuser1', $loginName) && hash_equals('testuser11', $pass)) {
        $ok = true;
        if ($modEntry === null) {
            $modEntry = ['name' => 'Администратор ОА г. Якутска'];
        }
    }

    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['is_moderator'] = true;
        $_SESSION['mod_login_name'] = $loginName;
        $_SESSION['mod_display_name'] = $modEntry['name'] ?? $loginName;
        $_SESSION['mod_fail_count'] = 0;
        unset($_SESSION['mod_locked_until']);
        audit_log($pdo, 'mod_login_ok', $loginName, 'Успешный вход сотрудника в контур модерации.');
        $_SESSION['flash_ok'] = 'Вы вошли в контур модерации Окружной администрации.';
    } else {
        $fails = (int)($_SESSION['mod_fail_count'] ?? 0) + 1;
        $_SESSION['mod_fail_count'] = $fails;
        audit_log($pdo, 'mod_login_fail', $loginName !== '' ? $loginName : 'unknown', "Неудачная попытка входа в панель модератора (#{$fails}).");
        if ($fails >= $maxModAttempts) {
            $_SESSION['mod_locked_until'] = time() + $lockoutSec;
            $_SESSION['flash_err'] = 'Превышено число попыток входа. Панель заблокирована на 15 минут.';
        } else {
            $_SESSION['flash_err'] = 'Неверный логин или пароль сотрудника.';
        }
    }
    header('Location: moderator.php');
    exit;
}

if (isset($_POST['mod_logout'])) {
    verify_csrf();
    $actor = $_SESSION['mod_login_name'] ?? 'moderator';
    audit_log($pdo, 'mod_logout', $actor, 'Выход из контура модерации.');
    unset($_SESSION['is_moderator'], $_SESSION['mod_login_name'], $_SESSION['mod_display_name'], $_SESSION['mod_gate_unlocked']);
    session_regenerate_id(true);
    header('Location: index.php');
    exit;
}

if (!empty($_SESSION['is_moderator']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $actor = $_SESSION['mod_login_name'] ?? 'moderator';

    if (isset($_POST['approve_idea_id'])) {
        $ideaId = (int)$_POST['approve_idea_id'];
        $note = clean_text((string)($_POST['moderation_note'] ?? ''), 300);
        $editedQ = clean_text((string)($_POST['survey_question'] ?? ''), 240);
        $pdo->prepare("UPDATE initiatives SET moderation_status = 'approved', moderation_note = ? WHERE id = ?")->execute([$note, $ideaId]);
        if ($editedQ !== '') {
            $pdo->prepare("UPDATE surveys SET question = ? WHERE idea_id = ?")->execute([$editedQ, $ideaId]);
        }
        audit_log($pdo, 'mod_approve_idea', $actor, "Принята инициатива №{$ideaId}.");
        $_SESSION['flash_ok'] = "Инициатива №{$ideaId} принята и опубликована для голосования.";
        header('Location: moderator.php');
        exit;
    }

    if (isset($_POST['reject_idea_id'])) {
        $ideaId = (int)$_POST['reject_idea_id'];
        $note = clean_text((string)($_POST['moderation_note'] ?? ''), 300);
        $tpl = clean_text((string)($_POST['reject_template'] ?? ''), 150);
        if ($note === '' && $tpl !== '') {
            $note = $tpl;
        }
        $pdo->prepare("UPDATE initiatives SET moderation_status = 'rejected', moderation_note = ? WHERE id = ?")->execute([$note, $ideaId]);
        audit_log($pdo, 'mod_reject_idea', $actor, "Отклонена инициатива №{$ideaId}.");
        $_SESSION['flash_ok'] = "Инициатива №{$ideaId} отклонена.";
        header('Location: moderator.php');
        exit;
    }

    if (isset($_POST['approve_all_pending_votes'])) {
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM votes WHERE moderation_status = 'pending'")->fetchColumn();
        $pdo->exec("UPDATE votes SET moderation_status = 'approved' WHERE moderation_status = 'pending'");
        rebuild_vote_chain($pdo);
        audit_log($pdo, 'mod_bulk_approve_votes', $actor, "Массово подтверждено SMS-голосов: {$cnt}.");
        $_SESSION['flash_ok'] = "Подтверждены все ожидающие SMS-голоса ({$cnt} шт.).";
        header('Location: moderator.php');
        exit;
    }

    if (isset($_POST['verify_user_phone'])) {
        $uPhone = (string)$_POST['verify_user_phone'];
        $pdo->prepare("UPDATE users SET verified_status = 'verified' WHERE phone = ?")->execute([$uPhone]);
        audit_log($pdo, 'mod_verify_user', $actor, "Подтверждён аккаунт {$uPhone}.");
        $_SESSION['flash_ok'] = 'Учётная запись гражданина подтверждена.';
        header('Location: moderator.php');
        exit;
    }
    if (isset($_POST['approve_vote_id'])) {
        $vid = (int)$_POST['approve_vote_id'];
        $pdo->prepare("UPDATE votes SET moderation_status = 'approved' WHERE id = ?")->execute([$vid]);
        rebuild_vote_chain($pdo);
        audit_log($pdo, 'mod_approve_vote', $actor, "Подтверждён голос №{$vid}.");
        $_SESSION['flash_ok'] = "Голос №{$vid} подтверждён и включён в протокол.";
        header('Location: moderator.php');
        exit;
    }
    if (isset($_POST['reject_vote_id'])) {
        $vid = (int)$_POST['reject_vote_id'];
        $pdo->prepare("UPDATE votes SET moderation_status = 'rejected' WHERE id = ?")->execute([$vid]);
        rebuild_vote_chain($pdo);
        audit_log($pdo, 'mod_reject_vote', $actor, "Отклонён голос №{$vid}.");
        $_SESSION['flash_ok'] = "Голос №{$vid} отклонён.";
        header('Location: moderator.php');
        exit;
    }
}

$isMod = !empty($_SESSION['is_moderator']);
$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_err'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

$ideaStatusFilter = $_GET['idea_status'] ?? 'all';
$ideaSearch = trim((string)($_GET['iq'] ?? ''));

$ideasList = [];
$countsByStatus = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
if ($isMod) {
    $allRawIdeas = $pdo->query("
        SELECT i.*, s.question AS survey_question
        FROM initiatives i
        LEFT JOIN surveys s ON s.idea_id = i.id
        ORDER BY i.id DESC
    ")->fetchAll();
    foreach ($allRawIdeas as $r) {
        $countsByStatus['all']++;
        $st = $r['moderation_status'] ?? 'approved';
        if (isset($countsByStatus[$st])) {
            $countsByStatus[$st]++;
        }
        if ($ideaStatusFilter !== 'all' && $st !== $ideaStatusFilter) {
            continue;
        }
        if ($ideaSearch !== '' && mb_stripos($r['title'] . ' ' . $r['author_phone'] . ' ' . $r['address_hint'], $ideaSearch, 0, 'UTF-8') === false) {
            continue;
        }
        $ideasList[] = $r;
    }
}

$allVotesChain = $pdo->query("
    SELECT v.*, so.option_text, i.title AS idea_title
    FROM votes v
    LEFT JOIN survey_options so ON so.id = v.option_id
    LEFT JOIN surveys s ON s.id = v.survey_id
    LEFT JOIN initiatives i ON i.id = s.idea_id
    ORDER BY v.id ASC
")->fetchAll();

$pendingVotesTotal = count(array_filter($allVotesChain, fn($v) => $v['moderation_status'] === 'pending'));

$chainValid = true;
$brokenAtId = null;
$expectedPrev = 'GENESIS';
foreach ($allVotesChain as $row) {
    if ($row['prev_hash'] !== $expectedPrev) {
        $chainValid = false;
        $brokenAtId = $row['id'];
        break;
    }
    $recalc = compute_vote_hash(
        (int)$row['survey_id'],
        (int)$row['option_id'],
        (string)$row['user_phone'],
        (string)$row['voted_at'],
        (string)$row['prev_hash'],
        (string)$row['moderation_status']
    );
    if ($row['entry_hash'] !== '' && !hash_equals($row['entry_hash'], $recalc)) {
        $chainValid = false;
        $brokenAtId = $row['id'];
        break;
    }
    $expectedPrev = $row['entry_hash'] !== '' ? $row['entry_hash'] : $expectedPrev;
}

$usersList = $isMod ? $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll() : [];
$auditRows = $isMod ? $pdo->query("SELECT * FROM security_audit ORDER BY id DESC LIMIT 25")->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Модерация и аудит безопасности — Голос горожанина</title>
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
                <div class="brand-sub">Контур модерации и ИБ</div>
            </div>
        </a>
        <div class="header-actions">
            <?php if ($isMod): ?>
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="nav-pill nav-drop-btn" aria-expanded="false" aria-haspopup="true">
                        <span>Выгрузки</span>
                        <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="nav-drop-menu nav-drop-right" role="menu">
                        <a href="export.php?format=csv" class="drop-item">📄 Протокол CSV</a>
                        <a href="export.php?format=json" class="drop-item">📦 Протокол JSON</a>
                        <a href="export.php?format=audit_json" class="drop-item">🛡️ Аудит ИБ</a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="icon-pill" aria-expanded="false" aria-haspopup="true">
                    <span>⚙️</span><span id="headerViewBadge" data-lang="RU">RU ● А</span>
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
                </div>
            </div>

            <a href="index.php?tab=home" class="nav-pill active">← На портал</a>

            <?php if ($isMod): ?>
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="user-pill-btn" aria-expanded="false" aria-haspopup="true">
                        <span class="user-dot user-dot-mod"></span>
                        <span class="user-short-name"><?= htmlspecialchars($_SESSION['mod_display_name'] ?? 'Модератор') ?></span>
                        <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="nav-drop-menu nav-drop-right" role="menu">
                        <div class="drop-user-meta">
                            <strong><?= htmlspecialchars($_SESSION['mod_display_name'] ?? 'Администратор ОА г. Якутска') ?></strong>
                            <span>Роль: Модератор портала</span>
                        </div>
                        <a href="index.php?tab=home" class="drop-item">🏠 На главную страницу</a>
                        <form method="POST" action="moderator.php" class="drop-form">
                            <?= csrf_field() ?>
                            <button type="submit" name="mod_logout" value="1" class="drop-item drop-item-danger">🚪 Завершить смену</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="wrap page-flex-main">
    <?php if ($flashOk): ?><div class="msg msg-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="msg msg-err"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

    <?php if (!$isMod): ?>
        <section class="box" style="max-width:480px;margin:0 auto">
            <div class="sec-tag">Закрытый контур администрации</div>
            <h1 class="sec-h mt-8 mb-16">Авторизация модератора</h1>

            <div class="preset-block mb-16">
                <div class="preset-label">Быстрый доступ сотрудника ОА г. Якутска:</div>
                <button type="button" id="fillModPresetBtn" class="preset-btn preset-btn-mod">
                    <span class="preset-title-row">
                        <span class="preset-title">Администратор ОА г. Якутска</span>
                        <span class="preset-role-tag">🛡️ Модератор</span>
                    </span>
                    <span class="preset-meta">Логин: testuser1 • Подставить учётные данные</span>
                </button>
            </div>

            <form method="POST" action="moderator.php">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="modLogin">Логин сотрудника ●</label>
                    <input type="text" id="modLogin" name="login" class="input" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="modPass">Пароль ●</label>
                    <input type="password" id="modPass" name="password" class="input" autocomplete="current-password" required>
                </div>
                <button type="submit" name="mod_login" value="1" class="btn btn-blue btn-full">Войти в панель модерации →</button>
                    <?php if (!empty($_SESSION['mod_fail_count']) || !empty($_SESSION['mod_locked_until'])): ?>
                        <div style="margin-top:10px;text-align:center">
                            <a href="moderator.php?unlock_mod=1" class="muted-text" style="font-size:0.85em">Сбросить счётчик попыток / разблокировать форму</a>
                        </div>
                    <?php endif; ?>
            </form>
        </section>
    <?php else: ?>
        <section class="box mb-16">
            <div class="sec-head">
                <div>
                    <div class="sec-tag">Модерация инициатив граждан</div>
                    <h2 class="sec-h mt-8">Принятие и отклонение предложенных инициатив</h2>
                </div>
                <div class="badge-row mt-8 mb-12">
                    <a href="moderator.php?idea_status=all" class="badge <?= $ideaStatusFilter === 'all' ? 'badge-active' : '' ?>">Все (<?= $countsByStatus['all'] ?>)</a>
                    <a href="moderator.php?idea_status=pending" class="badge badge-warn <?= $ideaStatusFilter === 'pending' ? 'badge-active' : '' ?>">На проверке (<?= $countsByStatus['pending'] ?>)</a>
                    <a href="moderator.php?idea_status=approved" class="badge <?= $ideaStatusFilter === 'approved' ? 'badge-active' : '' ?>">Принятые (<?= $countsByStatus['approved'] ?>)</a>
                    <a href="moderator.php?idea_status=rejected" class="badge badge-soft <?= $ideaStatusFilter === 'rejected' ? 'badge-active' : '' ?>">Отклонённые (<?= $countsByStatus['rejected'] ?>)</a>
                </div>
            </div>

            <form method="GET" action="moderator.php" class="filter-form mb-16">
                <input type="hidden" name="idea_status" value="<?= htmlspecialchars($ideaStatusFilter) ?>">
                <input type="text" name="iq" value="<?= htmlspecialchars($ideaSearch) ?>" class="input search-input" placeholder="Поиск по заголовку, телефону автора или адресу...">
                <button type="submit" class="btn btn-line btn-compact">Найти</button>
            </form>

            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>№</th><th>Округ</th><th>Инициатива и вопрос голосования</th><th>Автор</th><th>Статус</th><th>Решение администратора</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ideasList)): ?>
                            <tr><td colspan="6" style="color:var(--muted)">Заявок по выбранному фильтру нет.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($ideasList as $idea):
                            $dLabel = $districtMap[$idea['district_value']]['label'] ?? $idea['district_value'];
                            $stIdea = $idea['moderation_status'] ?? 'approved';
                        ?>
                            <tr>
                                <td>#<?= (int)$idea['id'] ?></td>
                                <td><?= htmlspecialchars($dLabel) ?></td>
                                <td>
                                    <div style="display:flex;gap:12px;align-items:flex-start">
                                        <img src="<?= htmlspecialchars(resolve_initiative_photo($idea)) ?>" alt="" style="width:76px;height:52px;object-fit:cover;border-radius:10px;border:1px solid var(--border);flex-shrink:0">
                                        <div>
                                            <strong><?= htmlspecialchars($idea['title']) ?></strong><br>
                                    <span style="color:var(--muted);font-size:0.88em"><?= htmlspecialchars($idea['description']) ?></span>
                                    <?php if (!empty($idea['address_hint'])): ?>
                                        <br><span style="font-size:0.85em;color:var(--muted)">Адрес: <?= htmlspecialchars($idea['address_hint']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($idea['moderation_note'])): ?>
                                        <br><span style="font-size:0.85em;color:var(--blue)">Комментарий: <?= htmlspecialchars($idea['moderation_note']) ?></span>
                                    <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($idea['author_phone']) ?></td>
                                <td>
                                    <?php if ($stIdea === 'approved'): ?>
                                        <span class="status-pill status-ok">Принята</span>
                                    <?php elseif ($stIdea === 'rejected'): ?>
                                        <span class="status-pill status-err">Отклонена</span>
                                    <?php else: ?>
                                        <span class="status-pill status-warn">На проверке</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="moderator.php" style="display:flex;flex-direction:column;gap:8px;min-width:250px">
                                        <?= csrf_field() ?>
                                        <input type="text" name="survey_question" class="input" style="min-height:38px;padding:7px 10px;font-size:0.86em" value="<?= htmlspecialchars($idea['survey_question'] ?? '') ?>" placeholder="Формулировка вопроса для голосования...">
                                        <select name="reject_template" class="input" style="min-height:38px;padding:7px 10px;font-size:0.86em">
                                            <option value="">Шаблон причины (если отклоняете)...</option>
                                            <option value="Дублирует действующее голосование по данному округу">Дублирует действующий опрос</option>
                                            <option value="Не указан точный адрес или ориентир в г. Якутске">Не указан точный адрес</option>
                                            <option value="Вопрос не относится к полномочиям ОА г. Якутска">Вне полномочий ОА г. Якутска</option>
                                        </select>
                                        <input type="text" name="moderation_note" class="input" style="min-height:38px;padding:7px 10px;font-size:0.86em" value="<?= htmlspecialchars($idea['moderation_note'] ?? '') ?>" placeholder="Комментарий модератора...">
                                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                                            <?php if ($stIdea !== 'approved'): ?>
                                                <button type="submit" name="approve_idea_id" value="<?= (int)$idea['id'] ?>" class="btn btn-blue btn-compact">Принять</button>
                                            <?php endif; ?>
                                            <?php if ($stIdea !== 'rejected'): ?>
                                                <button type="submit" name="reject_idea_id" value="<?= (int)$idea['id'] ?>" class="btn btn-line btn-compact">Отклонить</button>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box mb-16">
            <div class="sec-tag">Контроль целостности протокола</div>
            <h1 class="sec-h mt-8">Проверка целостности протокола голосований</h1>
            <p class="mt-8" style="color:var(--muted)">Сотрудник: <strong><?= htmlspecialchars($_SESSION['mod_display_name'] ?? $_SESSION['mod_login_name']) ?></strong>. Целостность записей протокола проверяется автоматически при каждом обращении.</p>
            <div class="mt-12" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <?php if ($chainValid): ?>
                    <span class="status-pill status-ok">✓ Цепочка целостности подтверждена (записей: <?= count($allVotesChain) ?>)</span>
                <?php else: ?>
                    <span class="status-pill status-err">! Нарушение цепочки хешей на записи №<?= (int)$brokenAtId ?></span>
                <?php endif; ?>
                <?php if ($pendingVotesTotal > 0): ?>
                    <form method="POST" action="moderator.php" style="display:inline">
                        <?= csrf_field() ?>
                        <button type="submit" name="approve_all_pending_votes" value="1" class="btn btn-blue btn-compact">Подтвердить все SMS-голоса (<?= $pendingVotesTotal ?>)</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <section class="box mb-16">
            <h2 class="sec-h mb-16">Учётные записи граждан</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>ФИО</th><th>Телефон</th><th>Способ входа</th><th>Статус</th><th>Действие</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usersList as $u): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td><?= htmlspecialchars($u['phone']) ?></td>
                                <td><?= htmlspecialchars($u['auth_method']) ?></td>
                                <td>
                                    <?php if ($u['verified_status'] === 'verified'): ?>
                                        <span class="status-pill status-ok">Подтверждён</span>
                                    <?php else: ?>
                                        <span class="status-pill status-warn">На проверке</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['verified_status'] !== 'verified'): ?>
                                        <form method="POST" action="moderator.php" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="verify_user_phone" value="<?= htmlspecialchars($u['phone']) ?>">
                                            <button type="submit" class="btn btn-blue btn-compact">Подтвердить</button>
                                        </form>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box mb-16">
            <h2 class="sec-h mb-16">Голоса в опросах и квитанции</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Инициатива</th><th>Телефон</th><th>Выбор</th><th>Квитанция</th><th>Статус</th><th>Решение</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allVotesChain as $v): ?>
                            <tr>
                                <td>#<?= (int)$v['id'] ?></td>
                                <td><?= htmlspecialchars($v['idea_title'] ?? ('Опрос #' . $v['survey_id'])) ?></td>
                                <td><?= htmlspecialchars($v['user_phone']) ?></td>
                                <td><?= htmlspecialchars($v['option_text'] ?? '') ?></td>
                                <td><code><?= htmlspecialchars($v['receipt_code']) ?></code></td>
                                <td>
                                    <?php if ($v['moderation_status'] === 'approved'): ?>
                                        <span class="status-pill status-ok">Учтён</span>
                                    <?php elseif ($v['moderation_status'] === 'rejected'): ?>
                                        <span class="status-pill status-err">Отклонён</span>
                                    <?php else: ?>
                                        <span class="status-pill status-warn">На проверке</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="moderator.php" style="display:flex;gap:6px;flex-wrap:wrap">
                                        <?= csrf_field() ?>
                                        <?php if ($v['moderation_status'] !== 'approved'): ?>
                                            <button type="submit" name="approve_vote_id" value="<?= (int)$v['id'] ?>" class="btn btn-blue btn-compact">Подтвердить</button>
                                        <?php endif; ?>
                                        <?php if ($v['moderation_status'] !== 'rejected'): ?>
                                            <button type="submit" name="reject_vote_id" value="<?= (int)$v['id'] ?>" class="btn btn-line btn-compact">Отклонить</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box">
            <h2 class="sec-h mb-16">Журнал аудита безопасности (последние 25 событий)</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr><th>Время</th><th>Событие</th><th>Субъект</th><th>Отпечаток</th><th>Детали</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditRows as $ar): ?>
                            <tr>
                                <td><?= htmlspecialchars($ar['created_at']) ?></td>
                                <td><code><?= htmlspecialchars($ar['event_type']) ?></code></td>
                                <td><?= htmlspecialchars($ar['actor']) ?></td>
                                <td><code><?= htmlspecialchars($ar['client_fp']) ?></code></td>
                                <td><?= htmlspecialchars($ar['details']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
<footer>
    <div class="wrap foot-row">
        <div><strong>Голос горожанина</strong> — Контур модерации Окружной администрации города Якутска</div>
        <div><a href="index.php?tab=home">Главная страница</a> • <a href="about.php">О портале и регламент</a></div>
    </div>
</footer>
<script src="assets/app.js?v=2026120320"></script>
</body>
</html>
