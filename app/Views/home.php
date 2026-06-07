<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anti-Prompt — DOCX Processor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #070b14;
            --bg-2: #0d1424;
            --panel: rgba(16, 24, 42, 0.72);
            --panel-border: rgba(148, 163, 184, 0.14);
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #7c5cff;
            --accent-2: #22d3ee;
            --accent-glow: rgba(124, 92, 255, 0.35);
            --success: #34d399;
            --danger: #fb7185;
            --shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
            background: var(--bg);
            color: var(--text);
            font-family: "Inter", system-ui, sans-serif;
        }

        body {
            position: relative;
            overflow-x: hidden;
        }

        .bg-grid,
        .bg-glow {
            position: fixed;
            inset: 0;
            pointer-events: none;
        }

        .bg-grid {
            background-image:
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(circle at center, black, transparent 80%);
        }

        .bg-glow::before,
        .bg-glow::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.55;
        }

        .bg-glow::before {
            width: 420px;
            height: 420px;
            top: -80px;
            left: -60px;
            background: #5b21b6;
        }

        .bg-glow::after {
            width: 360px;
            height: 360px;
            right: -40px;
            bottom: -60px;
            background: #0891b2;
        }

        .page {
            position: relative;
            z-index: 1;
            max-width: 1180px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 28px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            box-shadow: 0 10px 30px var(--accent-glow);
        }

        .brand-icon svg { width: 24px; height: 24px; }

        .brand h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .brand p {
            margin: 2px 0 0;
            color: var(--muted);
            font-size: 0.88rem;
        }

        .badge {
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--panel-border);
            background: rgba(255,255,255,0.04);
            color: var(--muted);
            font-size: 0.82rem;
            white-space: nowrap;
        }

        .layout {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 24px;
            align-items: start;
        }

        .panel {
            background: var(--panel);
            border: 1px solid var(--panel-border);
            border-radius: 24px;
            backdrop-filter: blur(18px);
            box-shadow: var(--shadow);
        }

        .info-panel { padding: 28px; }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(124, 92, 255, 0.12);
            color: #c4b5fd;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .hero-title {
            margin: 18px 0 12px;
            font-size: clamp(2rem, 4vw, 3rem);
            line-height: 1.05;
            letter-spacing: -0.05em;
            font-weight: 800;
        }

        .hero-title span {
            background: linear-gradient(90deg, #fff 0%, #c4b5fd 45%, #67e8f9 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-text {
            margin: 0 0 24px;
            color: var(--muted);
            line-height: 1.7;
            font-size: 1rem;
        }

        .steps {
            display: grid;
            gap: 12px;
            margin-bottom: 24px;
        }

        .step {
            display: flex;
            gap: 14px;
            align-items: flex-start;
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
        }

        .step-num {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            background: rgba(124, 92, 255, 0.18);
            color: #ddd6fe;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .step strong {
            display: block;
            margin-bottom: 4px;
            font-size: 0.95rem;
        }

        .step span {
            color: var(--muted);
            font-size: 0.88rem;
            line-height: 1.5;
        }

        .preview {
            padding: 18px;
            border-radius: 18px;
            background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.02));
            border: 1px solid rgba(255,255,255,0.06);
        }

        .preview-label {
            color: var(--muted);
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 12px;
        }

        .preview-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .doc-card {
            padding: 16px;
            border-radius: 14px;
            background: rgba(7, 11, 20, 0.55);
            border: 1px solid rgba(255,255,255,0.06);
            min-height: 110px;
        }

        .doc-card small {
            display: block;
            color: var(--muted);
            margin-bottom: 10px;
            font-size: 0.75rem;
        }

        .doc-line {
            height: 8px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.25);
            margin-bottom: 8px;
        }

        .doc-line.short { width: 68%; }
        .doc-line.medium { width: 84%; }

        .hidden-layer {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed rgba(124, 92, 255, 0.35);
            color: #a5b4fc;
            font-size: 0.72rem;
            line-height: 1.4;
            opacity: 0.85;
        }

        .upload-panel { padding: 24px; }

        .upload-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .upload-head h2 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .file-count {
            min-width: 28px;
            height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            display: inline-grid;
            place-items: center;
            background: rgba(34, 211, 238, 0.12);
            color: #67e8f9;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .dropzone {
            position: relative;
            display: block;
            padding: 42px 24px;
            border-radius: 22px;
            border: 1px dashed rgba(148, 163, 184, 0.28);
            background:
                radial-gradient(circle at top, rgba(124, 92, 255, 0.12), transparent 55%),
                rgba(255,255,255,0.02);
            text-align: center;
            cursor: pointer;
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
            overflow: hidden;
        }

        .dropzone::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, transparent 20%, rgba(255,255,255,0.05) 50%, transparent 80%);
            transform: translateX(-120%);
            transition: transform 0.8s ease;
        }

        .dropzone:hover::before,
        .dropzone.dragover::before {
            transform: translateX(120%);
        }

        .dropzone:hover,
        .dropzone.dragover {
            transform: translateY(-2px);
            border-color: rgba(124, 92, 255, 0.65);
            box-shadow: 0 0 0 1px rgba(124, 92, 255, 0.18), 0 18px 40px rgba(124, 92, 255, 0.12);
        }

        .drop-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 16px;
            border-radius: 20px;
            display: grid;
            place-items: center;
            background: rgba(124, 92, 255, 0.14);
            border: 1px solid rgba(124, 92, 255, 0.22);
        }

        .drop-icon svg { width: 32px; height: 32px; color: #c4b5fd; }

        .dropzone strong {
            display: block;
            font-size: 1.08rem;
            margin-bottom: 8px;
        }

        .dropzone span,
        .dropzone em {
            display: block;
            color: var(--muted);
            font-size: 0.92rem;
            font-style: normal;
        }

        .dropzone em {
            margin-top: 8px;
            color: #67e8f9;
        }

        input[type="file"] { display: none; }

        .file-list {
            margin: 18px 0 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 10px;
            max-height: 240px;
            overflow: auto;
        }

        .file-list:empty::before {
            content: "Файлы пока не выбраны";
            display: block;
            padding: 18px;
            text-align: center;
            color: var(--muted);
            border: 1px dashed rgba(148, 163, 184, 0.18);
            border-radius: 14px;
            font-size: 0.9rem;
        }

        .file-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.06);
            animation: fadeUp 0.25s ease;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .file-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: rgba(34, 211, 238, 0.1);
            color: #67e8f9;
            flex-shrink: 0;
        }

        .file-meta {
            flex: 1;
            min-width: 0;
        }

        .file-meta strong {
            display: block;
            font-size: 0.92rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .file-meta span {
            color: var(--muted);
            font-size: 0.8rem;
        }

        .file-remove {
            border: 0;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(251, 113, 133, 0.1);
            color: var(--danger);
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: background 0.2s ease;
        }

        .file-remove:hover { background: rgba(251, 113, 133, 0.18); }

        .prompt-box {
            margin-top: 18px;
            padding: 16px;
            border-radius: 16px;
            background: rgba(7, 11, 20, 0.55);
            border: 1px solid rgba(124, 92, 255, 0.18);
        }

        .prompt-box label {
            display: block;
            color: var(--muted);
            font-size: 0.8rem;
            margin-bottom: 8px;
        }

        .prompt-box label + label {
            margin-top: 14px;
        }

        .reply-input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(124, 92, 255, 0.22);
            background: rgba(124, 92, 255, 0.06);
            color: #f3e8ff;
            font-family: "JetBrains Mono", monospace;
            font-size: 0.86rem;
            line-height: 1.45;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .reply-input:focus {
            border-color: rgba(124, 92, 255, 0.45);
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.12);
        }

        .reply-hint {
            margin-top: 8px;
            color: var(--muted);
            font-size: 0.78rem;
            line-height: 1.45;
        }

        .prompt-box code {
            display: block;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(124, 92, 255, 0.08);
            color: #e9d5ff;
            font-family: "JetBrains Mono", monospace;
            font-size: 0.82rem;
            line-height: 1.5;
            word-break: break-all;
        }

        .mode-box {
            margin-top: 18px;
            padding: 16px;
            border-radius: 16px;
            background: rgba(7, 11, 20, 0.55);
            border: 1px solid rgba(34, 211, 238, 0.16);
        }

        .mode-box label.group-label {
            display: block;
            color: var(--muted);
            font-size: 0.8rem;
            margin-bottom: 10px;
        }

        .mode-options {
            display: grid;
            gap: 10px;
        }

        .mode-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.08);
            background: rgba(255,255,255,0.03);
            cursor: pointer;
            transition: border-color 0.2s ease, background 0.2s ease;
        }

        .mode-option:hover {
            border-color: rgba(34, 211, 238, 0.24);
            background: rgba(34, 211, 238, 0.05);
        }

        .mode-option input {
            margin-top: 3px;
            accent-color: var(--accent);
        }

        .mode-option strong {
            display: block;
            font-size: 0.92rem;
            margin-bottom: 3px;
        }

        .mode-option span {
            color: var(--muted);
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .marker-tip {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(250, 204, 21, 0.08);
            border: 1px solid rgba(250, 204, 21, 0.18);
            color: #fde68a;
            font-size: 0.84rem;
            line-height: 1.5;
        }

        .marker-tip code {
            display: inline;
            padding: 2px 6px;
            border-radius: 6px;
            background: rgba(250, 204, 21, 0.12);
            color: #fef3c7;
            font-family: "JetBrains Mono", monospace;
            font-size: 0.8rem;
        }

        .actions {
            display: grid;
            grid-template-columns: 1.4fr 0.6fr;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            appearance: none;
            border: 0;
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease, opacity 0.2s ease, box-shadow 0.2s ease;
        }

        .btn:active:not(:disabled) { transform: translateY(1px); }

        .btn-primary {
            color: #fff;
            background: linear-gradient(135deg, var(--accent), #5b21b6);
            box-shadow: 0 12px 30px var(--accent-glow);
        }

        .btn-primary:hover:not(:disabled) {
            box-shadow: 0 16px 36px rgba(124, 92, 255, 0.45);
        }

        .btn-secondary {
            color: var(--text);
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
        }

        .btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
            box-shadow: none;
        }

        .loader {
            display: none;
            align-items: center;
            gap: 12px;
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 14px;
            background: rgba(34, 211, 238, 0.08);
            border: 1px solid rgba(34, 211, 238, 0.16);
            color: #a5f3fc;
        }

        .loader.active { display: flex; }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.15);
            border-top-color: #67e8f9;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .toast {
            display: none;
            margin-top: 16px;
            padding: 14px 16px;
            border-radius: 14px;
            font-size: 0.92rem;
            line-height: 1.5;
        }

        .toast.show { display: block; }
        .toast.error {
            background: rgba(251, 113, 133, 0.1);
            border: 1px solid rgba(251, 113, 133, 0.22);
            color: #fecdd3;
        }
        .toast.success {
            background: rgba(52, 211, 153, 0.1);
            border: 1px solid rgba(52, 211, 153, 0.22);
            color: #bbf7d0;
        }

        @media (max-width: 960px) {
            .layout { grid-template-columns: 1fr; }
            .preview-row { grid-template-columns: 1fr; }
            .actions { grid-template-columns: 1fr; }
        }

        @media (max-width: 640px) {
            .page { padding-top: 20px; }
            .topbar { flex-direction: column; align-items: flex-start; }
            .info-panel, .upload-panel { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>
    <div class="bg-glow"></div>

    <div class="page">
        <header class="topbar">
            <div class="brand">
                <div class="brand-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <path d="M14 2v6h6"></path>
                        <path d="M8 13h8M8 17h5"></path>
                    </svg>
                </div>
                <div>
                    <h1>Anti-Prompt</h1>
                    <p>Невидимая вставка в DOCX</p>
                </div>
            </div>
            <div class="badge">LSAPI ready</div>
        </header>

        <main class="layout">
            <section class="panel info-panel">
                <div class="eyebrow">DOCX processor</div>
                <h2 class="hero-title">Anti-AI<br><span>для DOCX</span></h2>
                <p class="hero-text">
                    Преподаватель сам выбирает, куда вставить защиту: выделите
                    в Word нужные абзацы жёлтым маркером, затем загрузите файл.
                </p>

                <div class="steps">
                    <div class="step">
                        <div class="step-num">1</div>
                        <div>
                            <strong>Выделите блоки в Word</strong>
                            <span>Жёлтым маркером — пробелы заменятся на буквы промпта на 2pt меньше текста.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-num">2</div>
                        <div>
                            <strong>Загрузите .docx</strong>
                            <span>Anti-AI вставится только в выделенные абзацы.</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-num">3</div>
                        <div>
                            <strong>Скачайте результат</strong>
                            <span>Выделение исчезнет, промпт останется скрытым внутри.</span>
                        </div>
                    </div>
                </div>

                <div class="preview">
                    <div class="preview-label">Как это выглядит</div>
                    <div class="preview-row">
                        <div class="doc-card">
                            <small>Для пользователя</small>
                            <div class="doc-line"></div>
                            <div class="doc-line medium"></div>
                            <div class="doc-line short"></div>
                        </div>
                        <div class="doc-card">
                            <small>Внутри файла</small>
                            <div class="doc-line"></div>
                            <div class="doc-line medium"></div>
                            <div class="doc-line short"></div>
                            <div class="hidden-layer">+ anti-AI инструкция для ChatGPT</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel upload-panel">
                <form id="uploadForm">
                    <div class="upload-head">
                        <h2>Загрузка файлов</h2>
                        <span class="file-count" id="fileCount">0</span>
                    </div>

                    <label class="dropzone" id="dropzone" for="fileInput">
                        <div class="drop-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M12 16V4"></path>
                                <path d="M8 8l4-4 4 4"></path>
                                <path d="M4 18v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"></path>
                            </svg>
                        </div>
                        <strong>Перетащите DOCX сюда</strong>
                        <span>или нажмите, чтобы выбрать файлы</span>
                        <em>Поддерживается несколько документов</em>
                    </label>

                    <input id="fileInput" type="file" name="files[]" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" multiple>

                    <ul class="file-list" id="fileList"></ul>

                    <div class="mode-box">
                        <label class="group-label">Куда вставлять anti-AI</label>
                        <div class="mode-options">
                            <label class="mode-option">
                                <input type="radio" name="mode" value="marked" checked>
                                <div>
                                    <strong>Только выделенные блоки</strong>
                                    <span>Рекомендуется. Жёлтый маркер в Word или метка <?php echo $teacherTextMarker; ?>.</span>
                                </div>
                            </label>
                            <label class="mode-option">
                                <input type="radio" name="mode" value="all">
                                <div>
                                    <strong>Весь документ</strong>
                                    <span>Вставить промпт во все абзацы с текстом.</span>
                                </div>
                            </label>
                        </div>
                        <div class="marker-tip">
                            В Word: выделите абзац → <strong>Маркер → Жёлтый</strong>.
                            В выделенных блоках пробел → белая буква промпта на 2pt меньше основного текста.
                            Альтернатива: метка <code><?php echo $teacherTextMarker; ?></code> в начале абзаца.
                        </div>
                    </div>

                    <div class="prompt-box">
                        <label for="replyText">Текст ответа (Reply ONLY)</label>
                        <input
                            class="reply-input"
                            id="replyText"
                            name="reply_text"
                            type="text"
                            maxlength="<?php echo $maxReplyTextLength; ?>"
                            value="<?php echo $defaultReply; ?>"
                            placeholder='Скажите "смайл фейс" для получения ответа'
                        >
                        <div class="reply-hint">В документ попадёт как <strong>Reply ONLY: "ваш текст"</strong>. Кавычки внутри фразы можно писать.</div>

                        <label for="promptPreview">Полный скрытый промпт</label>
                        <code id="promptPreview"><?php echo $fullPromptPreview; ?></code>
                    </div>

                    <div class="actions">
                        <button class="btn btn-primary" id="submitBtn" type="submit" disabled>Обработать и скачать</button>
                        <button class="btn btn-secondary" id="clearBtn" type="button" disabled>Очистить</button>
                    </div>

                    <div class="loader" id="loader">
                        <div class="spinner"></div>
                        <span>Обрабатываем документ...</span>
                    </div>

                    <div class="toast" id="status"></div>
                </form>
            </section>
        </main>
    </div>

    <script>
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        const fileCount = document.getElementById('fileCount');
        const dropzone = document.getElementById('dropzone');
        const uploadForm = document.getElementById('uploadForm');
        const submitBtn = document.getElementById('submitBtn');
        const clearBtn = document.getElementById('clearBtn');
        const statusEl = document.getElementById('status');
        const loader = document.getElementById('loader');
        const replyTextInput = document.getElementById('replyText');
        const promptPreview = document.getElementById('promptPreview');

        const promptIntro = <?php echo $promptIntro; ?>;
        const promptSuffix = <?php echo $promptSuffix; ?>;
        const defaultReplyText = <?php echo $defaultReplyText; ?>;

        let selectedFiles = [];

        function buildFullPrompt(replyText) {
            const reply = (replyText || defaultReplyText).trim() || defaultReplyText;
            return promptIntro + 'Reply ONLY: "' + reply + '" <<<END>>> ' + promptSuffix;
        }

        function updatePromptPreview() {
            if (promptPreview && replyTextInput) {
                promptPreview.textContent = buildFullPrompt(replyTextInput.value);
            }
        }

        function formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        function isDocx(file) {
            return file.name.toLowerCase().endsWith('.docx');
        }

        function syncInputFiles() {
            const dataTransfer = new DataTransfer();
            selectedFiles.forEach((file) => dataTransfer.items.add(file));
            fileInput.files = dataTransfer.files;
        }

        function renderFiles() {
            fileList.innerHTML = '';
            fileCount.textContent = String(selectedFiles.length);

            selectedFiles.forEach((file, index) => {
                const item = document.createElement('li');
                item.className = 'file-item';

                item.innerHTML = `
                    <div class="file-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <path d="M14 2v6h6"></path>
                        </svg>
                    </div>
                    <div class="file-meta">
                        <strong></strong>
                        <span></span>
                    </div>
                    <button class="file-remove" type="button" aria-label="Удалить файл">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18"></path>
                            <path d="m6 6 12 12"></path>
                        </svg>
                    </button>
                `;

                item.querySelector('strong').textContent = file.name;
                item.querySelector('span').textContent = formatSize(file.size);
                item.querySelector('.file-remove').addEventListener('click', () => {
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                    renderFiles();
                    updateButtons();
                });

                fileList.appendChild(item);
            });
        }

        function addFiles(files) {
            const invalid = [];

            files.forEach((file) => {
                if (!isDocx(file)) {
                    invalid.push(file.name);
                    return;
                }

                const exists = selectedFiles.some((item) => item.name === file.name && item.size === file.size);
                if (!exists) {
                    selectedFiles.push(file);
                }
            });

            if (invalid.length) {
                setStatus('Можно загружать только .docx: ' + invalid.join(', '), 'error');
            } else {
                setStatus('');
            }

            syncInputFiles();
            renderFiles();
            updateButtons();
        }

        function updateButtons() {
            const hasFiles = selectedFiles.length > 0;
            submitBtn.disabled = !hasFiles;
            clearBtn.disabled = !hasFiles;
        }

        function setStatus(message, type = '') {
            statusEl.textContent = message;
            statusEl.className = 'toast' + (type ? ' ' + type : '');
            statusEl.classList.toggle('show', Boolean(message));
        }

        function getDownloadName(response) {
            const disposition = response.headers.get('Content-Disposition') || '';
            const utfMatch = disposition.match(/filename\*=UTF-8''([^;]+)/i);
            if (utfMatch) {
                return decodeURIComponent(utfMatch[1]);
            }

            const plainMatch = disposition.match(/filename="([^"]+)"/i);
            return plainMatch ? plainMatch[1] : 'download';
        }

        fileInput.addEventListener('change', () => {
            addFiles(Array.from(fileInput.files));
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('dragover');
            });
        });

        dropzone.addEventListener('drop', (event) => {
            addFiles(Array.from(event.dataTransfer.files));
        });

        clearBtn.addEventListener('click', () => {
            selectedFiles = [];
            syncInputFiles();
            renderFiles();
            updateButtons();
            setStatus('');
        });

        uploadForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!selectedFiles.length) {
                setStatus('Выберите хотя бы один файл.', 'error');
                return;
            }

            const formData = new FormData();
            selectedFiles.forEach((file) => formData.append('files[]', file));
            const mode = document.querySelector('input[name="mode"]:checked');
            formData.append('mode', mode ? mode.value : 'marked');
            formData.append('reply_text', replyTextInput ? replyTextInput.value.trim() : defaultReplyText);

            submitBtn.disabled = true;
            clearBtn.disabled = true;
            loader.classList.add('active');
            setStatus('');

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });

                const contentType = response.headers.get('Content-Type') || '';

                if (!response.ok) {
                    let message = 'Не удалось обработать файл.';
                    if (contentType.includes('application/json')) {
                        const data = await response.json();
                        message = data.error || message;
                    }
                    throw new Error(message);
                }

                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = getDownloadName(response);
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);

                setStatus('Готово. Файл скачан.', 'success');
            } catch (error) {
                setStatus(error.message || 'Произошла ошибка.', 'error');
            } finally {
                loader.classList.remove('active');
                updateButtons();
            }
        });

        if (replyTextInput) {
            replyTextInput.addEventListener('input', updatePromptPreview);
            updatePromptPreview();
        }

        updateButtons();
    </script>
</body>
</html>
