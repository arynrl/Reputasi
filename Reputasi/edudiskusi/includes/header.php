<?php
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
startSession();

$pageTitle = $pageTitle ?? 'EduDiskusi';
$_user = currentUser();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="EduDiskusi — Platform diskusi pendidikan modern untuk pelajar Indonesia. Tanya, diskusi, dan belajar bersama.">
    <meta name="theme-color" content="#0d1117">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="Platform diskusi pendidikan untuk semua jenjang">
    <meta property="og:image" content="<?= BASE_URL ?>/assets/img/og-image.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    accent: '#1d9bf0',
                    'accent-hover': '#1a8cd8',
                },
                fontFamily: {
                    sans: ['Plus Jakarta Sans', 'sans-serif'],
                }
            }
        }
    }
    </script>

    <!-- Custom CSS (loads after Tailwind for overrides) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

    <!-- Theme Init (prevent flash) -->
    <script>
    (function(){
        const t = localStorage.getItem('theme');
        if(t==='light') document.documentElement.classList.remove('dark');
        else document.documentElement.classList.add('dark');
    })();
    </script>

    <!-- BASE_URL for JS -->
    <script>const BASE_URL = '<?= BASE_URL ?>';</script>

    <style>
    /* Extra post-action button style not in Tailwind */
    .post-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 9999px;
        font-size: 14px;
        color: var(--color-text-muted);
        background: none;
        border: none;
        cursor: pointer;
        transition: all 0.15s;
        font-family: var(--font);
    }
    .post-action-btn:hover {
        background: var(--color-surface-2);
    }
    .post-action-btn .post-action-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        transition: background 0.15s;
    }
    .post-action-btn:hover .post-action-icon {
        background: rgba(29,155,240,0.1);
    }
    /* Composer */
    .composer-wrap {
        padding: 16px 20px;
        border-bottom: 1px solid var(--color-border);
        background: var(--color-surface);
    }
    .composer-textarea {
        background: transparent;
        border: none;
        outline: none;
        width: 100%;
        font-size: 18px;
        line-height: 1.5;
        color: var(--color-text);
        resize: none;
        min-height: 56px;
        font-family: var(--font);
    }
    .composer-textarea::placeholder { color: var(--color-text-muted); }
    .composer-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 12px;
        border-top: 1px solid var(--color-border);
        margin-top: 8px;
    }
    .composer-icon-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        color: var(--color-accent);
        background: none;
        border: none;
        cursor: pointer;
        font-size: 20px;
        transition: background 0.15s;
    }
    .composer-icon-btn:hover { background: var(--color-accent-glow); }
    /* Feed header tab */
    .feed-tab {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 14px 4px;
        font-weight: 600;
        font-size: 15px;
        color: var(--color-text-muted);
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.15s;
        text-decoration: none;
    }
    .feed-tab:hover { color: var(--color-text); background: var(--color-surface-2); }
    .feed-tab.active { color: var(--color-text); border-bottom-color: var(--color-accent); }
    /* Notification badge dot */
    .notif-dot {
        display: inline-block;
        width: 8px; height: 8px;
        background: var(--color-danger, #ef4444);
        border-radius: 50%;
        position: absolute;
        top: 6px; right: 6px;
        border: 2px solid var(--color-surface);
    }
    </style>
</head>
<body class="bg-primary text-primary min-h-screen antialiased" style="font-family: var(--font); background-color: var(--color-bg); color: var(--color-text);">

<!-- Toast Container -->
<div id="toast-container"></div>
