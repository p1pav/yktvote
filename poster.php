<?php
require_once __DIR__ . '/db.php';

$surveyId = (int)($_GET['survey'] ?? 0);
$ideaId = (int)($_GET['idea'] ?? 0);

$row = null;
if ($surveyId > 0) {
    $st = $pdo->prepare("
        SELECT s.id AS survey_id, s.question, s.ends_at,
               i.id AS idea_id, i.title, i.description, i.category, i.district_value, i.address_hint, i.photo_path,
               (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
        FROM surveys s
        INNER JOIN initiatives i ON i.id = s.idea_id
        WHERE s.id = ? AND i.moderation_status = 'approved'
        LIMIT 1
    ");
    $st->execute([$surveyId]);
    $row = $st->fetch() ?: null;
} elseif ($ideaId > 0) {
    $st = $pdo->prepare("
        SELECT s.id AS survey_id, s.question, s.ends_at,
               i.id AS idea_id, i.title, i.description, i.category, i.district_value, i.address_hint, i.photo_path,
               (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
        FROM initiatives i
        LEFT JOIN surveys s ON s.idea_id = i.id
        WHERE i.id = ? AND i.moderation_status = 'approved'
        LIMIT 1
    ");
    $st->execute([$ideaId]);
    $row = $st->fetch() ?: null;
}

if (!$row) {
    $row = $pdo->query("
        SELECT s.id AS survey_id, s.question, s.ends_at,
               i.id AS idea_id, i.title, i.description, i.category, i.district_value, i.address_hint, i.photo_path,
               (SELECT COUNT(*) FROM votes v WHERE v.survey_id = s.id AND v.moderation_status = 'approved') AS votes_count
        FROM surveys s
        INNER JOIN initiatives i ON i.id = s.idea_id
        WHERE i.moderation_status = 'approved' AND s.is_active = 1
        ORDER BY s.id ASC
        LIMIT 1
    ")->fetch() ?: null;
}

if (!$row) {
    http_response_code(404);
    echo 'Инициатива не найдена.';
    exit;
}

$sid = (int)($row['survey_id'] ?? 0);
$distName = $districtMap[$row['district_value']]['label'] ?? 'Город Якутск';
$catName = $categories[$row['category']]['ru'] ?? 'Городская среда';
$addrText = trim((string)($row['address_hint'] ?? '')) !== '' ? trim((string)$row['address_hint']) : ('г. Якутск, ' . $distName);
$votesCount = (int)($row['votes_count'] ?? 0);
$quorum = 50;
$pct = min(100, (int)round(($votesCount / max(1, $quorum)) * 100));
$endsAt = !empty($row['ends_at']) ? date('d.m.Y', strtotime((string)$row['ends_at'])) : '31.12.2026';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'yktvote.ru';
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$relativeTarget = $sid > 0 ? ('index.php?tab=voting&survey=' . $sid) : 'index.php?tab=initiatives';
$voteFullUrl = $scheme . '://' . $host . ($baseDir !== '' ? $baseDir : '') . '/' . $relativeTarget;

$descShort = clean_text((string)$row['description'], 320);
$autoPrint = (($_GET['autoprint'] ?? '') === '1');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Плакат для подъезда / остановки — <?= htmlspecialchars((string)$row['title']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
            padding: 20px 16px 40px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 794px;
            margin: 0 auto 16px;
            background: #0b1f4b;
            color: #f8fafc;
            border-radius: 18px;
            padding: 14px 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
        }
        .toolbar-info {
            font-size: 0.9rem;
            line-height: 1.35;
        }
        .toolbar-info strong {
            display: block;
            font-size: 1rem;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .t-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 16px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.88rem;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .t-btn:hover { transform: translateY(-1px); }
        .t-btn-primary { background: #2563eb; color: #ffffff; }
        .t-btn-secondary { background: #ffffff; color: #0f172a; }
        .t-btn-ghost { background: rgba(255,255,255,0.12); color: #ffffff; border-color: rgba(255,255,255,0.25); }

        /* Лист формата A4 */
        .poster-sheet {
            width: 794px;
            max-width: 100%;
            min-height: 1060px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            border: 2px solid #0f172a;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.16);
            padding: 28px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
        }
        .poster-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 14px;
            border-bottom: 3px solid #0b1f4b;
        }
        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }
        .brand-kicker {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #1d4ed8;
        }
        .brand-title {
            font-size: 1.42rem;
            font-weight: 900;
            color: #0b1f4b;
            line-height: 1.15;
        }
        .brand-sub {
            font-size: 0.84rem;
            color: #475569;
        }
        .survey-pill {
            text-align: right;
            background: #eff6ff;
            border: 2px solid #1d4ed8;
            border-radius: 14px;
            padding: 8px 14px;
            flex-shrink: 0;
        }
        .survey-pill-num {
            font-size: 1.05rem;
            font-weight: 900;
            color: #1d4ed8;
        }
        .survey-pill-date {
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            margin-top: 2px;
        }

        .call-banner {
            background: #0b1f4b;
            color: #ffffff;
            border-radius: 14px;
            padding: 13px 18px;
            text-align: center;
            margin-top: 14px;
        }
        .call-banner-top {
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #93c5fd;
            margin-bottom: 3px;
        }
        .call-banner-main {
            font-size: 1.28rem;
            font-weight: 900;
            line-height: 1.22;
        }

        .idea-block {
            margin-top: 14px;
        }
        .badges-line {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .p-badge {
            display: inline-block;
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 800;
            background: #dbeafe;
            color: #1e3a8a;
            border: 1px solid #93c5fd;
        }
        .p-badge-outline {
            background: #f8fafc;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .idea-title {
            font-size: 1.85rem;
            font-weight: 900;
            line-height: 1.16;
            color: #0f172a;
            margin-top: 8px;
        }
        .idea-address {
            margin-top: 8px;
            font-size: 0.98rem;
            font-weight: 700;
            color: #1e3a8a;
            background: #f1f5f9;
            padding: 8px 13px;
            border-radius: 10px;
            border-left: 4px solid #2563eb;
        }
        .idea-desc {
            margin-top: 10px;
            font-size: 1rem;
            line-height: 1.44;
            color: #1e293b;
        }

        .progress-card {
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 14px;
            padding: 13px 18px;
        }
        .progress-top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 0.98rem;
            font-weight: 800;
            margin-bottom: 7px;
        }
        .progress-track {
            width: 100%;
            height: 15px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            border: 1px solid #94a3b8;
        }
        .progress-fill {
            height: 100%;
            background: #1d4ed8;
        }
        .progress-note {
            margin-top: 7px;
            font-size: 0.85rem;
            color: #334155;
            font-weight: 600;
        }

        .qr-hero-box {
            display: grid;
            grid-template-columns: 215px 1fr;
            gap: 20px;
            align-items: center;
            border: 3px dashed #1d4ed8;
            border-radius: 18px;
            padding: 16px 20px;
            background: #f8fafc;
        }
        .qr-frame {
            width: 215px;
            height: 215px;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 14px;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #qrCanvas {
            width: 190px;
            height: 190px;
            display: block;
        }
        .qr-steps-title {
            font-size: 1.2rem;
            font-weight: 900;
            color: #0b1f4b;
            margin-bottom: 8px;
        }
        .qr-steps {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 0.95rem;
            line-height: 1.35;
        }
        .qr-steps li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
        }
        .step-num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #1d4ed8;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .direct-url-box {
            margin-top: 10px;
            padding: 7px 11px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 0.82rem;
            color: #334155;
            word-break: break-all;
        }

        .poster-footer {
            padding-top: 10px;
            border-top: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 0.8rem;
            color: #475569;
        }

        /* Убираем системные колонтитулы браузера (URL, дату, заголовок, номер страницы) */
        @page {
            size: A4 portrait;
            margin: 0;
        }
        @media print {
            html, body {
                width: 210mm;
                height: 297mm;
                overflow: hidden;
                background: #ffffff !important;
                padding: 8mm 10mm !important;
                margin: 0 !important;
            }
            .toolbar {
                display: none !important;
            }
            .poster-sheet {
                width: 100% !important;
                max-width: 100% !important;
                height: 281mm !important;
                min-height: 281mm !important;
                max-height: 281mm !important;
                box-shadow: none !important;
                border-radius: 12px !important;
                border: 2px solid #0f172a !important;
                padding: 10mm 12mm !important;
                gap: 10px !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .qr-hero-box {
                grid-template-columns: 195px 1fr !important;
                gap: 16px !important;
                padding: 13px 16px !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .qr-frame {
                width: 195px !important;
                height: 195px !important;
            }
            #qrCanvas {
                width: 172px !important;
                height: 172px !important;
            }
            .idea-title {
                font-size: 1.68rem !important;
            }
        }
        @media screen and (max-width: 720px) {
            .qr-hero-box {
                grid-template-columns: 1fr;
                justify-items: center;
            }
            .poster-sheet {
                padding: 20px 18px;
                min-height: auto;
            }
            .idea-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-info">
            <strong>Офлайн-мост для дворов и остановок • Листовка A4</strong>
            <span>Готовый макет для размещения в подъезде, на доске объявлений или тёплой остановке</span>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="t-btn t-btn-primary" onclick="window.print()">Печать / Скачать PDF (A4)</button>
            <button type="button" class="t-btn t-btn-secondary" id="downloadQrPngBtn">Скачать QR-код (PNG)</button>
            <a href="<?= htmlspecialchars($relativeTarget) ?>" class="t-btn t-btn-ghost">← К инициативе</a>
        </div>
    </div>

    <main class="poster-sheet" id="posterSheet">
        <div>
            <header class="poster-header">
                <div class="brand-wrap">
                    <img src="assets/ykt.png" alt="Герб Якутска" class="brand-logo">
                    <div>
                        <div class="brand-kicker">Республика Саха (Якутия)</div>
                        <div class="brand-title">Голос горожанина</div>
                        <div class="brand-sub">Официальный портал инициатив города Якутска</div>
                    </div>
                </div>
                <div class="survey-pill">
                    <div class="survey-pill-num"><?= $sid > 0 ? ('Голосование №' . $sid) : 'Инициатива' ?></div>
                    <div class="survey-pill-date">Приём голосов до <?= htmlspecialchars($endsAt) ?></div>
                </div>
            </header>

            <div class="call-banner">
                <div class="call-banner-top">Решаем вместе судьбу нашего двора и округа</div>
                <div class="call-banner-main">Поддержите инициативу соседей за 30 секунд!</div>
            </div>

            <div class="idea-block">
                <div class="badges-line">
                    <span class="p-badge"><?= htmlspecialchars($distName) ?></span>
                    <span class="p-badge p-badge-outline"><?= htmlspecialchars($catName) ?></span>
                </div>
                <h1 class="idea-title"><?= htmlspecialchars((string)$row['title']) ?></h1>
                <div class="idea-address">Место реализации: <?= htmlspecialchars($addrText) ?></div>
                <p class="idea-desc"><?= htmlspecialchars($descShort) ?></p>
            </div>
        </div>

        <div class="progress-card">
            <div class="progress-top">
                <span>Собрано голосов: <?= $votesCount ?> из <?= $quorum ?> (кворум)</span>
                <span><?= $pct ?>%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
            </div>
            <div class="progress-note">
                Каждый голос фиксируется в защищённом реестре с выдачей индивидуальной квитанции для проверки.
            </div>
        </div>

        <section class="qr-hero-box" aria-label="QR-код для быстрого голосования">
            <div class="qr-frame">
                <canvas id="qrCanvas" width="216" height="216" data-url="<?= htmlspecialchars($voteFullUrl, ENT_QUOTES, 'UTF-8') ?>"></canvas>
            </div>
            <div>
                <h2 class="qr-steps-title">Как проголосовать с телефона:</h2>
                <ul class="qr-steps">
                    <li><span class="step-num">1</span><span>Откройте камеру смартфона и наведите на QR-код.</span></li>
                    <li><span class="step-num">2</span><span>Сразу откроется бюллетень именно этой инициативы без поиска по сайту.</span></li>
                    <li><span class="step-num">3</span><span>Подтвердите голос через Госуслуги (ЕСИА) или по SMS и получите квитанцию.</span></li>
                </ul>
                <div class="direct-url-box">
                    Прямая ссылка: <strong><?= htmlspecialchars($voteFullUrl) ?></strong>
                </div>
            </div>
        </section>

        <footer class="poster-footer">
            <span>Окружная администрация города Якутска • Портал «Голос горожанина»</span>
            <span>Листовка сформирована для информирования жителей</span>
        </footer>
    </main>

    <script>
    (function () {
        const EXP = new Uint8Array(512);
        const LOG = new Uint8Array(256);
        let x = 1;
        for (let i = 0; i < 255; i++) {
            EXP[i] = x;
            LOG[x] = i;
            x <<= 1;
            if (x & 0x100) x ^= 0x11d;
        }
        for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];

        function gfMul(a, b) {
            return (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
        }
        function rsGenPoly(deg) {
            let poly = [1];
            for (let i = 0; i < deg; i++) {
                const next = new Array(poly.length + 1).fill(0);
                const factor = EXP[i];
                for (let j = 0; j < poly.length; j++) {
                    next[j] ^= poly[j];
                    next[j + 1] ^= gfMul(poly[j], factor);
                }
                poly = next;
            }
            return poly;
        }
        function rsEncode(data, ecLen) {
            const gen = rsGenPoly(ecLen);
            const res = data.concat(new Array(ecLen).fill(0));
            for (let i = 0; i < data.length; i++) {
                const coef = res[i];
                if (coef !== 0) {
                    for (let j = 0; j < gen.length; j++) {
                        res[i + j] ^= gfMul(gen[j], coef);
                    }
                }
            }
            return res.slice(data.length);
        }

        const VERSIONS = [
            null,
            { ver: 1, total: 26, data: 19, ec: 7, align: [] },
            { ver: 2, total: 44, data: 34, ec: 10, align: [6, 18] },
            { ver: 3, total: 70, data: 55, ec: 15, align: [6, 22] },
            { ver: 4, total: 100, data: 80, ec: 20, align: [6, 26] },
            { ver: 5, total: 134, data: 108, ec: 26, align: [6, 30] },
            { ver: 6, total: 172, data: 136, ec: 36, align: [6, 34] }
        ];

        function buildQrMatrix(text) {
            const bytes = Array.from(new TextEncoder().encode(text));
            let spec = null;
            for (let v = 1; v < VERSIONS.length; v++) {
                if (bytes.length + 2 <= VERSIONS[v].data) {
                    spec = VERSIONS[v];
                    break;
                }
            }
            if (!spec) spec = VERSIONS[VERSIONS.length - 1];
            const maxBytes = spec.data - 2;
            const payload = bytes.slice(0, maxBytes);

            const bits = [];
            const pushBits = (val, len) => {
                for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
            };
            pushBits(0b0100, 4);
            pushBits(payload.length, 8);
            payload.forEach(b => pushBits(b, 8));
            pushBits(0, Math.min(4, spec.data * 8 - bits.length));
            while (bits.length % 8 !== 0) bits.push(0);

            const codewords = [];
            for (let i = 0; i < bits.length; i += 8) {
                let b = 0;
                for (let j = 0; j < 8; j++) b = (b << 1) | bits[i + j];
                codewords.push(b);
            }
            const pads = [0xec, 0x11];
            let pIdx = 0;
            while (codewords.length < spec.data) {
                codewords.push(pads[pIdx % 2]);
                pIdx++;
            }
            const ecWords = rsEncode(codewords, spec.ec);
            const fullStream = codewords.concat(ecWords);

            const size = spec.ver * 4 + 17;
            const mod = Array.from({ length: size }, () => new Int8Array(size).fill(-1));
            const isFunc = Array.from({ length: size }, () => new Uint8Array(size));

            const setFunc = (r, c, v) => {
                if (r >= 0 && r < size && c >= 0 && c < size) {
                    mod[r][c] = v ? 1 : 0;
                    isFunc[r][c] = 1;
                }
            };

            const drawFinder = (r0, c0) => {
                for (let dr = -1; dr <= 7; dr++) {
                    for (let dc = -1; dc <= 7; dc++) {
                        const inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
                        const inInner = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
                        const onBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
                        setFunc(r0 + dr, c0 + dc, inOuter && (onBorder || inInner) ? 1 : 0);
                    }
                }
            };
            drawFinder(0, 0);
            drawFinder(0, size - 7);
            drawFinder(size - 7, 0);

            if (spec.align.length === 2) {
                const c = spec.align[1];
                for (let dr = -2; dr <= 2; dr++) {
                    for (let dc = -2; dc <= 2; dc++) {
                        const dark = Math.max(Math.abs(dr), Math.abs(dc)) !== 1;
                        setFunc(c + dr, c + dc, dark ? 1 : 0);
                    }
                }
            }

            for (let i = 8; i < size - 8; i++) {
                setFunc(6, i, i % 2 === 0 ? 1 : 0);
                setFunc(i, 6, i % 2 === 0 ? 1 : 0);
            }
            setFunc(size - 8, 8, 1);

            for (let i = 0; i < 9; i++) {
                if (i !== 6) {
                    isFunc[8][i] = 1;
                    isFunc[i][8] = 1;
                }
            }
            for (let i = 0; i < 8; i++) {
                isFunc[8][size - 1 - i] = 1;
                isFunc[size - 1 - i][8] = 1;
            }

            let bitIdx = 0;
            const totalBits = fullStream.length * 8;
            let dirUp = true;
            for (let col = size - 1; col > 0; col -= 2) {
                if (col === 6) col--;
                for (let step = 0; step < size; step++) {
                    const r = dirUp ? (size - 1 - step) : step;
                    for (let dx = 0; dx < 2; dx++) {
                        const c = col - dx;
                        if (!isFunc[r][c]) {
                            let bit = 0;
                            if (bitIdx < totalBits) {
                                const byteVal = fullStream[bitIdx >>> 3];
                                bit = (byteVal >>> (7 - (bitIdx & 7))) & 1;
                                bitIdx++;
                            }
                            if ((r + c) % 2 === 0) bit ^= 1;
                            mod[r][c] = bit;
                        }
                    }
                }
                dirUp = !dirUp;
            }

            const fmt = 0x77c4;
            const fmtBits = [];
            for (let i = 14; i >= 0; i--) fmtBits.push((fmt >>> i) & 1);
            const coords1 = [
                [8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],
                [7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]
            ];
            const coords2 = [
                [size-1,8],[size-2,8],[size-3,8],[size-4,8],[size-5,8],[size-6,8],[size-7,8],
                [8,size-8],[8,size-7],[8,size-6],[8,size-5],[8,size-4],[8,size-3],[8,size-2],[8,size-1]
            ];
            for (let i = 0; i < 15; i++) {
                mod[coords1[i][0]][coords1[i][1]] = fmtBits[i];
                mod[coords2[i][0]][coords2[i][1]] = fmtBits[i];
            }
            return mod;
        }

        const canvas = document.getElementById('qrCanvas');
        if (canvas) {
            const url = canvas.getAttribute('data-url') || window.location.href;
            const matrix = buildQrMatrix(url);
            const n = matrix.length;
            const quiet = 2;
            const total = n + quiet * 2;
            const pxSize = 260;
            canvas.width = pxSize;
            canvas.height = pxSize;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, pxSize, pxSize);
            const cell = pxSize / total;
            ctx.fillStyle = '#0b1f4b';
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < n; c++) {
                    if (matrix[r][c] === 1) {
                        ctx.fillRect(Math.floor((c + quiet) * cell), Math.floor((r + quiet) * cell), Math.ceil(cell), Math.ceil(cell));
                    }
                }
            }

            const dlBtn = document.getElementById('downloadQrPngBtn');
            if (dlBtn) {
                dlBtn.addEventListener('click', () => {
                    const link = document.createElement('a');
                    link.download = 'qr-golos-gorozhanina-<?= (int)$sid ?>.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                });
            }
        }

        <?php if ($autoPrint): ?>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
        <?php endif; ?>
    })();
    </script>
</body>
</html>
