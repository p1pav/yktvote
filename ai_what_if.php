<?php
require_once __DIR__ . '/security.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Метод не поддерживается.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = json_decode((string)$rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = (string)($payload['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$expectedCsrf = (string)($_SESSION['csrf_token'] ?? '');
if ($csrf === '' || $expectedCsrf === '' || !hash_equals($expectedCsrf, $csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Ошибка проверки безопасности. Обновите страницу.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!check_rate_limit($pdo, 'ai_what_if', 30, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Слишком много запросов. Подождите минуту.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$mode = (string)($payload['mode'] ?? 'district_forecast');
$districtVal = (string)($payload['district_value'] ?? 'all');
if ($districtVal !== 'all' && !isset($districtMap[$districtVal])) {
    $districtVal = 'all';
}
$street = clean_text((string)($payload['street'] ?? ''), 140);
$scenario = clean_text((string)($payload['scenario'] ?? ''), 240);
$surveyId = (int)($payload['survey_id'] ?? 0);

function clean_plain_text(string $s): string {
    $s = str_replace(['**', '__', '`'], '', $s);
    $s = preg_replace('/(?<!\w)\*([^*]+)\*(?!\w)/u', '$1', $s);
    $s = preg_replace('/^\s*#{1,6}\s+/mu', '', $s);
    $s = preg_replace('/\s*\([a-z0-9_\-]+\.php(?:\?[^)]*)?\)/iu', '', $s);
    $s = preg_replace('/\b[a-z0-9_\-]+\.php(?:\?[a-z0-9_=&%-]*)?/iu', '', $s);
    return trim((string)$s);
}

function extract_responses_payload(array $decoded): string {
    if (!empty($decoded['output_text']) && is_string($decoded['output_text'])) {
        return trim($decoded['output_text']);
    }
    $parts = [];
    if (!empty($decoded['output']) && is_array($decoded['output'])) {
        foreach ($decoded['output'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (($item['type'] ?? '') === 'message' && !empty($item['content']) && is_array($item['content'])) {
                foreach ($item['content'] as $c) {
                    if (is_array($c) && isset($c['text']) && is_string($c['text'])) {
                        $parts[] = $c['text'];
                    }
                }
            } elseif (isset($item['text']) && is_string($item['text'])) {
                $parts[] = $item['text'];
            }
        }
    }
    if (!empty($parts)) {
        return trim(implode("\n", $parts));
    }
    if (!empty($decoded['choices'][0]['message']['content'])) {
        return trim((string)$decoded['choices'][0]['message']['content']);
    }
    return '';
}

function call_relay_json(array $siteConfig, string $instructions, string $userPrompt): ?array {
    $aiCfg = $siteConfig['ai'] ?? [];
    if (empty($aiCfg['enabled']) || empty($aiCfg['api_key']) || !function_exists('curl_init')) {
        return null;
    }
    $baseUrl = rtrim((string)($aiCfg['base_url'] ?? 'https://codex-relay.codes/v1'), '/');
    $apiKey = trim((string)$aiCfg['api_key']);
    $model = (string)($aiCfg['model'] ?? 'gpt-6.1-terra');
    $effort = (string)($aiCfg['what_if_reasoning_effort'] ?? 'medium');
    $timeout = max(12, (int)($aiCfg['timeout_sec'] ?? 35));

    $body = [
        'model' => $model,
        'instructions' => $instructions,
        'input' => [
            ['role' => 'user', 'content' => $userPrompt],
        ],
        'reasoning' => ['effort' => $effort],
        'max_output_tokens' => 1800,
    ];

    $ch = curl_init($baseUrl . '/responses');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }
    $txt = extract_responses_payload($decoded);
    if ($txt === '') {
        return null;
    }
    $txt = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($txt));
    $start = strpos((string)$txt, '{');
    $end = strrpos((string)$txt, '}');
    if ($start !== false && $end !== false && $end > $start) {
        $jsonStr = substr((string)$txt, $start, $end - $start + 1);
        $parsed = json_decode($jsonStr, true);
        if (is_array($parsed)) {
            return $parsed;
        }
    }
    return null;
}

try {
    $rows = $pdo->query("
        SELECT s.id AS survey_id, s.question, s.ends_at,
               i.id AS idea_id, i.title, i.description, i.category, i.district_value, i.address_hint, i.photo_path,
               (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
        FROM surveys s
        INNER JOIN initiatives i ON i.id = s.idea_id
        WHERE i.moderation_status = 'approved' AND s.is_active = 1
        ORDER BY s.id ASC
    ")->fetchAll();
} catch (Throwable $e) {
    $rows = [];
}

if ($mode === 'initiative_impact') {
    $target = null;
    foreach ($rows as $r) {
        if ((int)$r['survey_id'] === $surveyId) {
            $target = $r;
            break;
        }
    }
    if (!$target && count($rows) > 0) {
        $target = $rows[0];
    }
    if (!$target) {
        echo json_encode(['ok' => false, 'error' => 'Инициатива не найдена.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $distLabel = $districtMap[$target['district_value']]['label'] ?? 'Город Якутск';
    $catLabel = $categories[$target['category']]['ru'] ?? 'Благоустройство';
    $addr = (string)($target['address_hint'] ?: $distLabel);
    $votesNow = (int)$target['votes_count'];
    $quorum = 50;
    $leftVotes = max(0, $quorum - $votesNow);

    $ctxLine = "Инициатива: {$target['title']}. Вопрос голосования: {$target['question']}. Описание: {$target['description']}. Округ/село: {$distLabel}. Адрес/ориентир: {$addr}. Сфера: {$catLabel}. Сейчас голосов: {$votesNow} из {$quorum}.";
    if ($street !== '') {
        $ctxLine .= " Улица/маршрут жителя: {$street}.";
    }
    if ($scenario !== '') {
        $ctxLine .= " Сценарий жителя: {$scenario}.";
    }

    $instructions = 'Ты — аналитик городской среды Якутска на портале «Голос горожанина». Дай жителю персональный разбор инициативы простым, живым русским языком БЕЗ звёздочек **, БЕЗ Markdown и БЕЗ имён файлов (.php). Верни ТОЛЬКО валидный JSON строго с тремя строковыми ключами: '
        . '{"what_changes": "2-3 предложения: что конкретно изменится на улице/в округе или селе для маршрута и повседневной жизни жителя", '
        . '"pros_and_nuances": "2-3 предложения: главные аргументы ЗА и важные практические нюансы для Якутска (короткий летний строительный сезон, вечная мерзлота/водоотвод, схема проезда, освещение в полярную зиму и т.п.)", '
        . '"outcome_if_approved": "1-2 предложения: какой практический результат получит территория после набора кворума и включения в план работ ОА г. Якутска"}.';

    $aiRes = call_relay_json($siteConfig, $instructions, $ctxLine);

    if (is_array($aiRes) && !empty($aiRes['what_changes'])) {
        $whatChanges = clean_plain_text((string)$aiRes['what_changes']);
        $prosNuances = clean_plain_text((string)($aiRes['pros_and_nuances'] ?? ''));
        $outcome = clean_plain_text((string)($aiRes['outcome_if_approved'] ?? ''));
        $source = 'ai';
    } else {
        $scenPrefix = $scenario !== '' ? "С учётом вашего сценария («{$scenario}»)" : "Для жителей территории ({$distLabel})";
        $streetPart = $street !== '' ? " в районе «{$street}»" : ($addr !== '' ? " в районе ориентира «{$addr}»" : '');
        $whatChanges = "{$scenPrefix} реализация проекта «{$target['title']}»{$streetPart} сделает ежедневный маршрут безопаснее и предсказуемее: обновится участок в сфере «{$catLabel}» с прямой привязкой к точкам притяжения округа.";
        $prosNuances = "Главный плюс — устранение локальной проблемы силами муниципальной программы. Важный нюанс для условий Якутска: основные монтажные и дорожные работы привязаны к короткому тёплому сезону, а при обустройстве учитываются водоотвод, морозостойкость материалов и освещённость в зимний период.";
        $outcome = $leftVotes > 0
            ? "Сейчас собрано {$votesNow} из {$quorum} голосов (осталось {$leftVotes}). После достижения кворума проект включается в план работ Окружной администрации г. Якутска, а ваш голос фиксируется в криптографическом протоколе с квитанцией."
            : "Кворум в {$quorum} голосов уже достигнут ({$votesNow} голосов), но каждый дополнительный голос повышает приоритет проекта при формировании графика работ на территории «{$distLabel}».";
        $source = 'smart_local';
    }

    echo json_encode([
        'ok' => true,
        'mode' => 'initiative_impact',
        'source' => $source,
        'survey_id' => (int)$target['survey_id'],
        'title' => (string)$target['title'],
        'district' => $distLabel,
        'address' => $addr,
        'votes_count' => $votesNow,
        'quorum' => $quorum,
        'what_changes' => $whatChanges,
        'pros_and_nuances' => $prosNuances,
        'outcome_if_approved' => $outcome,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$distLabel = $districtVal === 'all' ? 'весь городской округ Якутск' : ($districtMap[$districtVal]['label'] ?? 'Город Якутск');

$catalogLines = [];
foreach ($rows as $r) {
    $dL = $districtMap[$r['district_value']]['label'] ?? 'Якутск';
    $cL = $categories[$r['category']]['ru'] ?? 'Благоустройство';
    $catalogLines[] = "ID={$r['survey_id']} | Округ={$dL} (код={$r['district_value']}) | Категория={$cL} | Название={$r['title']} | Адрес={$r['address_hint']} | Описание={$r['description']} | Голосов={$r['votes_count']} из 50";
}

$userQuery = "Выбранный округ/село: {$distLabel} (код={$districtVal}).\n"
    . ($street !== '' ? "Улица или маршрут жителя: {$street}.\n" : '')
    . ($scenario !== '' ? "Повседневный сценарий жителя: {$scenario}.\n" : "Сценарий: повседневная жизнь и передвижение по округу.\n")
    . "Активные инициативы на голосовании:\n" . implode("\n", $catalogLines);

$instructions = "Ты — персональный городской навигатор портала «Голос горожанина» (г. Якутск). Проанализируй активные инициативы и покажи жителю, как они лично изменят его ежедневный маршрут и среду. "
    . "Пиши живым, конкретным русским языком БЕЗ звёздочек **, БЕЗ Markdown и БЕЗ имён файлов (.php). "
    . "Выбери 1–3 наиболее релевантные инициативы (в первую очередь из выбранного округа или напрямую подходящие под сценарий/улицу). "
    . "Верни ТОЛЬКО валидный JSON строго в формате:\n"
    . "{\n"
    . '  "headline": "Короткий персональный заголовок (например: Нашли 2 инициативы в Центральном округе, которые меняют ваш утренний маршрут)",' . "\n"
    . '  "summary": "2 предложения: общий персональный вывод для этого жителя и его сценария",' . "\n"
    . '  "items": [' . "\n"
    . "    {\n"
    . '      "survey_id": 1,' . "\n"
    . '      "personal_impact": "1-2 предложения: как именно это коснётся ежедневного маршрута/двора/остановки жителя",' . "\n"
    . '      "why_vote_now": "1 предложение: почему голос важен именно сейчас (укажи текущее число голосов и близость к кворуму)",' . "\n"
    . '      "result_if_wins": "1 предложение: конкретный результат на местности, если проект наберёт голоса"' . "\n"
    . "    }\n"
    . "  ]\n"
    . "}";

$aiForecast = call_relay_json($siteConfig, $instructions, $userQuery);

$rowById = [];
foreach ($rows as $r) {
    $rowById[(int)$r['survey_id']] = $r;
}

$finalItems = [];
$headline = '';
$summary = '';
$source = 'ai';

if (is_array($aiForecast) && !empty($aiForecast['items']) && is_array($aiForecast['items'])) {
    $headline = clean_plain_text((string)($aiForecast['headline'] ?? ''));
    $summary = clean_plain_text((string)($aiForecast['summary'] ?? ''));
    foreach ($aiForecast['items'] as $it) {
        if (!is_array($it)) {
            continue;
        }
        $sid = (int)($it['survey_id'] ?? 0);
        if (!isset($rowById[$sid])) {
            continue;
        }
        $baseRow = $rowById[$sid];
        $finalItems[] = [
            'survey_id' => $sid,
            'title' => (string)$baseRow['title'],
            'district' => $districtMap[$baseRow['district_value']]['label'] ?? 'Якутск',
            'address' => (string)($baseRow['address_hint'] ?: ($districtMap[$baseRow['district_value']]['label'] ?? 'Якутск')),
            'photo' => resolve_initiative_photo(['id' => (int)$baseRow['idea_id'], 'photo_path' => (string)$baseRow['photo_path']]),
            'votes_count' => (int)$baseRow['votes_count'],
            'quorum' => 50,
            'personal_impact' => clean_plain_text((string)($it['personal_impact'] ?? '')),
            'why_vote_now' => clean_plain_text((string)($it['why_vote_now'] ?? '')),
            'result_if_wins' => clean_plain_text((string)($it['result_if_wins'] ?? '')),
            'vote_url' => 'index.php?tab=voting&survey=' . $sid,
        ];
    }
}

if (empty($finalItems)) {
    $source = 'smart_local';
    $scored = [];
    $needle = mb_strtolower($street . ' ' . $scenario, 'UTF-8');
    foreach ($rows as $r) {
        $score = 0;
        if ($districtVal !== 'all' && $r['district_value'] === $districtVal) {
            $score += 50;
        }
        $hay = mb_strtolower($r['title'] . ' ' . $r['description'] . ' ' . $r['address_hint'], 'UTF-8');
        if ($street !== '' && mb_stripos($hay, $street, 0, 'UTF-8') !== false) {
            $score += 40;
        }
        if (preg_match('/коляск|пешк|тротуар|двор|сквер|площадк|остановк/u', $needle) && in_array($r['category'], ['improvement', 'social', 'transport'], true)) {
            $score += 20;
        }
        if (preg_match('/машин|авто|дорог|утром|проезд|освещ|темн/u', $needle) && in_array($r['category'], ['roads', 'transport'], true)) {
            $score += 20;
        }
        if (preg_match('/частн|сектор|село|наслег|марх|хатас|маган|табаг|пригород/u', $needle) && in_array($r['district_value'], ['markha', 'khatassy', 'tulagino', 'magan', 'tabaga', 'kangalassy', 'prigorodny'], true)) {
            $score += 25;
        }
        $scored[] = ['score' => $score, 'row' => $r];
    }
    usort($scored, static function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    $picked = array_slice($scored, 0, 2);

    $cntPicked = count($picked);
    $headline = $districtVal !== 'all'
        ? "Нашли {$cntPicked} ключевые инициативы для территории «{$distLabel}»"
        : "Подобрали {$cntPicked} инициативы Якутска под ваш маршрут";
    $summary = $scenario !== ''
        ? "Проанализировали активные голосования с учётом вашего сценария («{$scenario}»)" . ($street !== '' ? " и ориентира «{$street}»" : '') . ". Ниже — проекты, которые напрямую повлияют на ваш ежедневный путь."
        : "Показываем проекты на голосовании, которые напрямую меняют инфраструктуру, освещение и комфорт передвижения на выбранной территории.";

    foreach ($picked as $p) {
        $r = $p['row'];
        $sid = (int)$r['survey_id'];
        $dName = $districtMap[$r['district_value']]['label'] ?? 'Якутск';
        $vNow = (int)$r['votes_count'];
        $vLeft = max(0, 50 - $vNow);
        $addrTxt = (string)($r['address_hint'] ?: $dName);

        $descLow = mb_strtolower(mb_substr((string)$r['description'], 0, 1, 'UTF-8'), 'UTF-8') . mb_substr((string)$r['description'], 1, null, 'UTF-8');
        $impact = "Проект затрагивает участок по адресу «{$addrTxt}» ({$dName}): {$descLow}";
        if ($scenario !== '') {
            $impact = "Для вашего сценария («{$scenario}») это меняет участок «{$addrTxt}»: {$descLow}";
        }
        $whyNow = $vLeft > 0
            ? "Сейчас у инициативы {$vNow} из 50 голосов — не хватает всего {$vLeft}, чтобы закрепить приоритет на включение в план работ."
            : "Кворум в 50 голосов уже пройден ({$vNow}), но дополнительная поддержка усиливает позицию проекта в графике финансирования.";
        $resWins = "Если проект наберёт голоса, объект по адресу «{$addrTxt}» войдёт в план работ ОА г. Якутска с публичным контролем исполнения.";

        $finalItems[] = [
            'survey_id' => $sid,
            'title' => (string)$r['title'],
            'district' => $dName,
            'address' => $addrTxt,
            'photo' => resolve_initiative_photo(['id' => (int)$r['idea_id'], 'photo_path' => (string)$r['photo_path']]),
            'votes_count' => $vNow,
            'quorum' => 50,
            'personal_impact' => $impact,
            'why_vote_now' => $whyNow,
            'result_if_wins' => $resWins,
            'vote_url' => 'index.php?tab=voting&survey=' . $sid,
        ];
    }
}

echo json_encode([
    'ok' => true,
    'mode' => 'district_forecast',
    'source' => $source,
    'headline' => $headline,
    'summary' => $summary,
    'items' => $finalItems,
], JSON_UNESCAPED_UNICODE);
