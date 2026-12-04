<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/lang.php';

if (!function_exists('ensure_initiative_placeholder')) {
    function ensure_initiative_placeholder(): string {
        $rel = 'assets/photos/placeholder_idea.svg';
        $abs = __DIR__ . '/' . $rel;
        if (!is_file($abs)) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450" width="800" height="450"><defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0b1f4b"/><stop offset="55%" stop-color="#123678"/><stop offset="100%" stop-color="#0f4c81"/></linearGradient></defs><rect width="800" height="450" fill="url(#bg)"/><circle cx="400" cy="195" r="46" fill="rgba(255,255,255,0.10)" stroke="rgba(147,197,253,0.45)" stroke-width="2"/><rect x="374" y="175" width="52" height="40" rx="8" fill="none" stroke="#93c5fd" stroke-width="2.5"/><circle cx="391" cy="190" r="4.5" fill="#93c5fd"/><path d="M378 209l13-13 9 9 8-7 14 11" fill="none" stroke="#93c5fd" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><text x="400" y="274" text-anchor="middle" fill="#e2e8f0" font-family="system-ui,-apple-system,sans-serif" font-size="20" font-weight="600">Инициатива города Якутска</text><text x="400" y="302" text-anchor="middle" fill="#93c5fd" font-family="system-ui,-apple-system,sans-serif" font-size="14">Фотография не прикреплена</text></svg>';
            @file_put_contents($abs, $svg);
        }
        return $rel;
    }
}

if (!function_exists('resolve_initiative_photo')) {
    function resolve_initiative_photo(array $row): string {
        $raw = ltrim(trim((string)($row['photo_path'] ?? '')), '/');
        if ($raw !== '' && !str_contains($raw, '..')) {
            $abs = __DIR__ . '/' . $raw;
            if (is_file($abs) && filesize($abs) > 0) {
                return $raw;
            }
        }
        $id = (int)($row['id'] ?? $row['idea_id'] ?? 0);
        if ($id > 0) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $boundRel = "uploads/idea_{$id}.{$ext}";
                if (is_file(__DIR__ . '/' . $boundRel) && filesize(__DIR__ . '/' . $boundRel) > 0) {
                    return $boundRel;
                }
            }
        }
        return ensure_initiative_placeholder();
    }
}

$districts = [
    ['value' => 'tsentralny', 'label' => 'Центральный округ', 'sah' => 'Киин уокурук'],
    ['value' => 'avtodorozhny', 'label' => 'Автодорожный округ', 'sah' => 'Автодорожнай уокурук'],
    ['value' => 'gagarinsky', 'label' => 'Гагаринский округ', 'sah' => 'Гагаринскай уокурук'],
    ['value' => 'gubinsky', 'label' => 'Губинский округ', 'sah' => 'Губинскай уокурук'],
    ['value' => 'oktyabrsky', 'label' => 'Октябрьский округ', 'sah' => 'Октябрьскай уокурук'],
    ['value' => 'promyshlenny', 'label' => 'Промышленный округ', 'sah' => 'Промышленнай уокурук'],
    ['value' => 'saisarsky', 'label' => 'Сайсарский округ', 'sah' => 'Сайсары уокуруга'],
    ['value' => 'stroitelny', 'label' => 'Строительный округ', 'sah' => 'Строительнай уокурук'],
    ['value' => 'markha', 'label' => 'мкр. Марха', 'sah' => 'Марха микрооройуона'],
    ['value' => 'khatassy', 'label' => 'с. Хатассы', 'sah' => 'Хатас нэһилиэгэ'],
    ['value' => 'tulagino', 'label' => 'Тулагино-Кильдямский наслег', 'sah' => 'Тулагы-Киллэм нэһилиэгэ'],
    ['value' => 'magan', 'label' => 'с. Маган', 'sah' => 'Маҕан сэлиэнньэтэ'],
    ['value' => 'tabaga', 'label' => 'с. Табага', 'sah' => 'Табаҕа сэлиэнньэтэ'],
    ['value' => 'kangalassy', 'label' => 'мкр. Кангалассы', 'sah' => 'Хаҥалас микрооройуона'],
    ['value' => 'prigorodny', 'label' => 'с. Пригородное', 'sah' => 'Пригороднай сэлиэнньэ'],
];

$districtMap = [];
foreach ($districts as $d) {
    $districtMap[$d['value']] = $d;
}

$categories = [
    'improvement' => ['ru' => 'Благоустройство и дворы', 'sah' => 'Тиэргэни тупсарыы'],
    'roads' => ['ru' => 'Дороги и освещение', 'sah' => 'Суоллар уонна уот'],
    'transport' => ['ru' => 'Транспорт и остановки', 'sah' => 'Тырааныспар уонна тохтобуллар'],
    'ecology' => ['ru' => 'Экология и озеленение', 'sah' => 'Экология уонна көҕөрдүү'],
    'social' => ['ru' => 'Социальная среда и спорт', 'sah' => 'Уопсастыбаннай эйгэ уонна успуорт'],
];

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0775, true);
}
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
}

$dbPath = $dataDir . '/yktvote.sqlite';
$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');

$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    district_value TEXT NOT NULL DEFAULT 'tsentralny',
    auth_method TEXT NOT NULL DEFAULT 'ЕСИА',
    verified_status TEXT NOT NULL DEFAULT 'verified',
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS initiatives (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    category TEXT NOT NULL DEFAULT 'improvement',
    district_value TEXT NOT NULL DEFAULT 'tsentralny',
    address_hint TEXT DEFAULT '',
    photo_path TEXT DEFAULT '',
    author_name TEXT NOT NULL,
    author_phone TEXT NOT NULL,
    moderation_status TEXT NOT NULL DEFAULT 'pending',
    moderation_note TEXT DEFAULT '',
    views_count INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS surveys (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idea_id INTEGER NOT NULL UNIQUE,
    question TEXT NOT NULL,
    ends_at TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (idea_id) REFERENCES initiatives(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS survey_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    survey_id INTEGER NOT NULL,
    option_text TEXT NOT NULL,
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS votes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    survey_id INTEGER NOT NULL,
    option_id INTEGER NOT NULL,
    user_phone TEXT NOT NULL,
    receipt_code TEXT NOT NULL UNIQUE,
    moderation_status TEXT NOT NULL DEFAULT 'approved',
    voted_at TEXT NOT NULL,
    prev_hash TEXT NOT NULL,
    entry_hash TEXT NOT NULL,
    UNIQUE(survey_id, user_phone),
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES survey_options(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS security_audit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_type TEXT NOT NULL,
    actor TEXT NOT NULL,
    client_fp TEXT NOT NULL,
    details TEXT NOT NULL,
    created_at TEXT NOT NULL
);
");


$initCols = $pdo->query("PRAGMA table_info(initiatives)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('views_count', $initCols, true)) {
    $pdo->exec("ALTER TABLE initiatives ADD COLUMN views_count INTEGER NOT NULL DEFAULT 0");
}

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

$cntInit = (int)$pdo->query("SELECT COUNT(*) FROM initiatives")->fetchColumn();
if ($cntInit === 0) {
    $now = date('Y-m-d H:i:s');
    $seedUsers = [
        ['Николаев Айсен Сергеевич', '+79142220101', 'tsentralny', 'ЕСИА', 'verified', $now],
        ['Иванова Мария Петровна', '+79142220102', 'avtodorozhny', 'ЕСИА', 'verified', $now],
        ['Слепцов Дьулустан Васильевич', '+79142220103', 'saisarsky', 'ЕСИА', 'verified', $now],
        ['Модератор ОА г. Якутска', '+79140000000', 'tsentralny', 'ЕСИА', 'verified', $now],
    ];
    $uIns = $pdo->prepare("INSERT OR IGNORE INTO users (full_name, phone, district_value, auth_method, verified_status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($seedUsers as $su) {
        $uIns->execute($su);
    }

    $seedIdeas = [
        [
            'Освещение во дворе дома по ул. Автодорожная, 12',
            'Установка энергоэффективных светодиодных опор освещения вдоль внутриквартального проезда и детской площадки.',
            'roads',
            'avtodorozhny',
            'ул. Автодорожная, д. 12',
            'assets/photos/park_lights.jpg',
            'Иванова Мария Петровна',
            '+79142220102',
            'approved',
            'Поддержать установку светодиодного освещения во дворе по ул. Автодорожная, 12?'
        ],
        [
            'Тёплая автобусная остановка «Сайсары» у школы №14',
            'Обустройство закрытого тёплого павильона с электронным табло расписания маршрутов и видеонаблюдением.',
            'transport',
            'saisarsky',
            'ул. Лермонтова, ост. «Сайсары»',
            'assets/photos/yakutsk_hero.jpg',
            'Слепцов Дьулустан Васильевич',
            '+79142220103',
            'approved',
            'Одобрить строительство тёплой остановки «Сайсары» у школы №14?'
        ],
        [
            'Сквер и зона отдыха на берегу озера Талое',
            'Обновление пешеходных дорожек, установка скамеек, урн и вечерней подсветки прогулочной зоны.',
            'improvement',
            'tsentralny',
            'пр. Ленина / оз. Талое',
            'assets/photos/square_bench.jpg',
            'Николаев Айсен Сергеевич',
            '+79142220101',
            'approved',
            'Включить благоустройство прогулочной зоны у озера Талое в план работ?'
        ],
        [
            'Детская и спортивная площадка в мкр. Марха',
            'Монтаж безопасного резинового покрытия, уличных тренажёров и игрового комплекса для детей.',
            'social',
            'markha',
            'мкр. Марха, ул. Советская',
            'assets/photos/playground.jpg',
            'Николаев Айсен Сергеевич',
            '+79142220101',
            'approved',
            'Поддержать обустройство детской и спортивной площадки в мкр. Марха?'
        ],
    ];

    $iIns = $pdo->prepare("INSERT INTO initiatives (title, description, category, district_value, address_hint, photo_path, author_name, author_phone, moderation_status, moderation_note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?)");
    $sIns = $pdo->prepare("INSERT INTO surveys (idea_id, question, ends_at, is_active) VALUES (?, ?, ?, 1)");
    $oIns = $pdo->prepare("INSERT INTO survey_options (survey_id, option_text) VALUES (?, ?)");

    $endsAt = date('Y-m-d 23:59:59', strtotime('+14 days'));
    $surveyIds = [];
    $optionMap = [];

    foreach ($seedIdeas as $si) {
        $iIns->execute([$si[0], $si[1], $si[2], $si[3], $si[4], $si[5], $si[6], $si[7], $si[8], $now]);
        $ideaId = (int)$pdo->lastInsertId();
        $sIns->execute([$ideaId, $si[9], $endsAt]);
        $sId = (int)$pdo->lastInsertId();
        $surveyIds[] = $sId;
        $oIns->execute([$sId, 'Поддерживаю']);
        $optYes = (int)$pdo->lastInsertId();
        $oIns->execute([$sId, 'Не поддерживаю']);
        $optNo = (int)$pdo->lastInsertId();
        $optionMap[$sId] = [$optYes, $optNo];
    }

    $vIns = $pdo->prepare("INSERT INTO votes (survey_id, option_id, user_phone, receipt_code, moderation_status, voted_at, prev_hash, entry_hash) VALUES (?, ?, ?, ?, 'approved', ?, 'GENESIS', '')");
    $seedVotes = [
        [$surveyIds[0], $optionMap[$surveyIds[0]][0], '+79142220101', 'YKT2026A0001'],
        [$surveyIds[0], $optionMap[$surveyIds[0]][0], '+79142220102', 'YKT2026A0002'],
        [$surveyIds[0], $optionMap[$surveyIds[0]][1], '+79142220103', 'YKT2026A0003'],
        [$surveyIds[1], $optionMap[$surveyIds[1]][0], '+79142220101', 'YKT2026B0001'],
        [$surveyIds[2], $optionMap[$surveyIds[2]][0], '+79142220102', 'YKT2026C0001'],
    ];
    foreach ($seedVotes as $sv) {
        $vIns->execute([$sv[0], $sv[1], $sv[2], $sv[3], $now]);
    }
    rebuild_vote_chain($pdo);
}
