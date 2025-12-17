<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Space Dashboard</title>

  {{-- Основные библиотеки --}}
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

  {{-- Google Fonts: Fira Mono (Основной, читаемый шрифт с поддержкой кириллицы) --}}
  <link href="https://fonts.googleapis.com/css2?family=Fira+Mono:wght@400;700&display=swap" rel="stylesheet">
  {{-- Google Fonts: Share Tech Mono (Для акцентов и цифр) --}}
  <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">

  {{-- =======================================================
       ВСТРОЕННЫЕ СТИЛИ (Для работы без npm/сборки)
       ======================================================= --}}
  <style>
    /* -------------------------------------------
       ЦВЕТОВАЯ ПАЛИТРА
       ------------------------------------------- */
    :root {
      --color-primary: #00ffff;        /* Неон-Голубой */
      --color-accent: #ffcc00;         /* Неон-Желтый */
      --color-background: #050a10;     /* Глубокий Фон */
      --color-card-bg: rgba(10, 25, 45, 0.9); /* Фон карточки */
      --color-card-border: #00ffff60;
      --color-text-bright: #e0ffff;    /* Основной текст */
      --color-text-dim: #a9d4e5;       /* Приглушенный текст (но не серый) */
    }

    /* ГЛОБАЛЬНЫЕ СТИЛИ (ФОН, ШРИФТ) */
    body {
        background-color: var(--color-background) !important;
        color: var(--color-text-bright) !important;
        /* ИЗМЕНЕНИЕ ШРИФТА ДЛЯ КИРИЛЛИЦЫ */
        font-family: 'Fira Mono', 'Consolas', monospace;
    }

    /* АНИМАЦИЯ ПУЛЬСАЦИИ */
    @keyframes neon-pulse {
        0%, 100% { text-shadow: 0 0 5px var(--color-primary), 0 0 10px #00ffff50; }
        50% { text-shadow: 0 0 10px var(--color-primary), 0 0 20px #00ffff80; }
    }

    /* --- СТИЛИ КОНТЕНТА (НЕОНОВАЯ ТЕМА) --- */

    .display-6 {
        color: var(--color-primary);
        text-shadow: 0 0 10px rgba(0, 255, 255, 0.7);
        animation: neon-pulse 3s ease-in-out infinite alternate;
    }

    /* Стиль Карточек */
    .card {
        background-color: var(--color-card-bg) !important;
        border: 1px solid var(--color-card-border) !important;
        box-shadow: 0 0 15px rgba(0, 255, 255, 0.3) !important;
        transition: box-shadow 0.3s;
    }
    .card:hover {
        box-shadow: 0 0 25px rgba(0, 255, 255, 0.5) !important;
    }

    .card-header {
        background-color: #1a3250 !important;
        border-bottom: 1px solid var(--color-primary) !important;
        color: var(--color-primary) !important;
        text-transform: uppercase;
        /* animation: neon-pulse 3s ease-in-out infinite alternate; */ /* Можно добавить пульсацию */
    }

    /* Акцентный текст (цифры, данные) */
    /* Используем Share Tech Mono для сильного акцента */
    .fs-4 {
        color: var(--color-accent); /* Желто-оранжевый */
        text-shadow: 0 0 5px rgba(255, 204, 0, 0.6);
        font-family: 'Share Tech Mono', monospace;
    }

    /* ПОВЫШЕНИЕ КОНТРАСТНОСТИ ТЕКСТА */
    .small, .text-muted, label.small, .card-title, .form-label {
        color: var(--color-text-dim) !important;
        font-weight: 500;
    }
    .card-title {
        color: var(--color-text-bright) !important;
        text-transform: uppercase;
        font-size: 1.1rem;
    }

    /* Стиль Кнопок и Инпутов */
    .btn-primary {
        background-color: var(--color-primary); border-color: var(--color-primary); color: var(--color-background);
        font-weight: bold; box-shadow: 0 0 10px rgba(0, 255, 255, 0.8);
    }
    .form-control, .form-select {
        background-color: #1a3250 !important; color: var(--color-text-bright) !important;
        border: 1px solid var(--color-primary) !important;
    }

    /* Стиль карты */
    #map{height:340px; border: 1px solid var(--color-primary);}


    /* --- ТАБЛИЦА АРХИВА (ISS Data Log) --- */
    .table-custom { color: var(--color-text-bright); }
    .table-custom th {
        background-color: #1a3250;
        color: var(--color-primary);
        text-transform: uppercase;
        border-bottom: 2px solid var(--color-primary) !important;
    }
    .table-custom td {
        border-bottom: 1px solid #00ffff30 !important;
        font-size: 0.9rem;
    }
    .table-custom tr:hover {
        background-color: rgba(0, 255, 255, 0.1) !important;
    }

    /* Бейджи видимости */
    .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.85em; font-weight: bold; }
    .status-day { background-color: #10b981; color: #fff; box-shadow: 0 0 10px #10b981; }
    .status-night { background-color: #3b82f6; color: #fff; box-shadow: 0 0 10px #3b82f6; }


    /* Стили для JWST-галереи */
    .jwst-slider{position:relative}
    .jwst-track{
      display:flex; gap:.75rem; overflow:auto; scroll-snap-type:x mandatory; padding:.25rem;
      border: 1px solid var(--color-card-border);
    }
    .jwst-item{flex:0 0 180px; scroll-snap-align:start}
    .jwst-item img{width:100%; height:180px; object-fit:cover; border-radius:.5rem; border: 1px solid var(--color-accent);}
    .jwst-cap{font-size:.85rem; margin-top:.25rem; color: var(--color-text-dim);}
    .jwst-nav{position:absolute; top:40%; transform:translateY(-50%); z-index:2}
    .jwst-prev{left:-.25rem} .jwst-next{right:-.25rem}

    /* СТИЛИ ДЛЯ <PRE> */
    pre {
        color: #10b981 !important; /* Яркий цвет для кода */
        background-color: #00000050 !important;
        border: 1px solid #00ffff10;
    }
  </style>

  {{-- Скрипты, которые должны быть в <head> --}}
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
{{-- НАВИГАЦИОННЫЙ БАР УДАЛЕН --}}

{{-- Здесь будет вставлено содержимое dashboard.blade.php --}}
@yield('content')

{{-- Скрипты, которые должны быть в конце <body> --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
