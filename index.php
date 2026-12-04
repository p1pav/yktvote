<?php
require_once __DIR__ . '/security.php';
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['ru', 'sah'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (($_SESSION['lang'] ?? 'ru') === 'sah') ? 'sah' : 'ru';

$allowedTabs = ['home', 'voting', 'initiatives', 'propose', 'cabinet'];
$requestedTab = (string)($_GET['tab'] ?? 'home');
$activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'home';

$user = $_SESSION['user'] ?? null;
$canSeeModeration = user_has_mod_clearance();
$pendingIdeasBadge = (int)$pdo->query("SELECT COUNT(*) FROM initiatives WHERE moderation_status = 'pending'")->fetchColumn();

$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_err'] ?? null;
$lastReceipt = $_SESSION['last_receipt'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_err'], $_SESSION['last_receipt']);

// Загружаем все активные опросы по одобренным инициативам
$allSurveys = $pdo->query("
    SELECT s.id, s.idea_id, s.question, s.ends_at,
           i.title AS idea_title, i.description, i.category, i.district_value, i.address_hint, i.photo_path,
           COALESCE(i.views_count, 0) AS views_count,
           (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
    FROM surveys s
    INNER JOIN initiatives i ON i.id = s.idea_id
    WHERE i.moderation_status = 'approved' AND s.is_active = 1
    ORDER BY s.id ASC
")->fetchAll();

$totalCityVotes = (int)$pdo->query("SELECT COUNT(*) FROM votes WHERE moderation_status = 'approved'")->fetchColumn();

$requestedSurveyId = (int)($_GET['survey'] ?? 0);
$survey = null;
foreach ($allSurveys as $sItem) {
    if ((int)$sItem['id'] === $requestedSurveyId) {
        $survey = $sItem;
        break;
    }
}
if ($survey === null && count($allSurveys) > 0) {
    $survey = $allSurveys[0];
}
$activeSurveyId = $survey ? (int)$survey['id'] : 0;
if ($activeTab === 'voting' && $survey && !empty($survey['idea_id'])) {
    $seenKey = 'viewed_idea_' . (int)$survey['idea_id'];
    if (empty($_SESSION[$seenKey])) {
        $_SESSION[$seenKey] = 1;
        $updView = $pdo->prepare("UPDATE initiatives SET views_count = COALESCE(views_count, 0) + 1 WHERE id = ?");
        $updView->execute([(int)$survey['idea_id']]);
        $survey['views_count'] = (int)($survey['views_count'] ?? 0) + 1;
    }
}

$surveyOptions = [];
$totalVotes = 0;
$userVotedRow = null;

if ($activeSurveyId > 0) {
    $optSt = $pdo->prepare("
        SELECT so.id, so.option_text,
               (SELECT COUNT(*) FROM votes v WHERE v.option_id = so.id AND v.moderation_status = 'approved') AS cnt
        FROM survey_options so
        WHERE so.survey_id = ?
        ORDER BY so.id ASC
    ");
    $optSt->execute([$activeSurveyId]);
    $surveyOptions = $optSt->fetchAll();
    foreach ($surveyOptions as $o) {
        $totalVotes += (int)$o['cnt'];
    }

    if ($user && !empty($user['phone'])) {
        $uvSt = $pdo->prepare("SELECT * FROM votes WHERE survey_id = ? AND user_phone = ? LIMIT 1");
        $uvSt->execute([$activeSurveyId, $user['phone']]);
        $userVotedRow = $uvSt->fetch() ?: null;
    }
}

// Фильтрация инициатив для каталога и карты
$catFilter = (string)($_GET['category'] ?? 'all');
if ($catFilter !== 'all' && !isset($categories[$catFilter])) {
    $catFilter = 'all';
}
$filter = (string)($_GET['district'] ?? 'all');
if ($filter !== 'all' && !isset($districtMap[$filter])) {
    $filter = 'all';
}
$searchQ = trim((string)($_GET['q'] ?? ''));

$where = ["i.moderation_status = 'approved'"];
$params = [];
if ($catFilter !== 'all') {
    $where[] = "i.category = ?";
    $params[] = $catFilter;
}
if ($filter !== 'all') {
    $where[] = "i.district_value = ?";
    $params[] = $filter;
}
if ($searchQ !== '') {
    $where[] = "(i.title LIKE ? OR i.description LIKE ? OR i.address_hint LIKE ?)";
    $like = '%' . $searchQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sqlInit = "
    SELECT i.*, s.id AS survey_id,
           (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
    FROM initiatives i
    LEFT JOIN surveys s ON s.idea_id = i.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY i.id DESC
";
$initSt = $pdo->prepare($sqlInit);
$initSt->execute($params);
$initiatives = $initSt->fetchAll();

// Данные личного кабинета
$myIdeas = [];
$myVotes = [];
if ($user && !empty($user['phone'])) {
    $miSt = $pdo->prepare("
        SELECT i.*, s.id AS survey_id
        FROM initiatives i
        LEFT JOIN surveys s ON s.idea_id = i.id
        WHERE i.author_phone = ?
        ORDER BY i.id DESC
    ");
    $miSt->execute([$user['phone']]);
    $myIdeas = $miSt->fetchAll();

    $mvSt = $pdo->prepare("
        SELECT v.*, so.option_text, i.title AS idea_title
        FROM votes v
        LEFT JOIN survey_options so ON so.id = v.option_id
        LEFT JOIN surveys s ON s.id = v.survey_id
        LEFT JOIN initiatives i ON i.id = s.idea_id
        WHERE v.user_phone = ?
        ORDER BY v.id DESC
    ");
    $mvSt->execute([$user['phone']]);
    $myVotes = $mvSt->fetchAll();
}

$currentReturnUrl = 'index.php?tab=' . urlencode($activeTab) . ($activeSurveyId > 0 ? '&survey=' . $activeSurveyId : '');
$encodedReturn = urlencode($currentReturnUrl);

require __DIR__ . '/template.html.php';
