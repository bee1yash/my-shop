<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title ?? 'Облік товарів') ?></title>
    <style>
    :root {
        --bg: #121212;
        --surface: #1e1e1e;
        --border: #333;
        --text: #e6e6e6;
        --muted: #9a9a9a;
        --accent: #4f8cff;
        --error: #ff6b6b;
    }
    body {
        font-family: Arial, sans-serif;
        max-width: 1200px;
        margin: 20px auto;
        background: var(--bg);
        color: var(--text);
    }
    a { color: var(--accent); }
    table {
        border-collapse: collapse;
        width: 100%;
        margin-top: 16px;
        background: var(--surface);
    }
    th, td {
        border: 1px solid var(--border);
        padding: 6px 10px;
        text-align: left;
    }
    th { color: var(--muted); }
    .error { color: var(--error); margin: 10px 0; }
    form input, form select {
        margin-right: 6px;
        padding: 6px 8px;
        background: var(--surface);
        color: var(--text);
        border: 1px solid var(--border);
        border-radius: 4px;
    }
    nav { margin-bottom: 16px; }
    nav a { margin-right: 16px; }
    .filters { margin: 16px 0; }
    .muted { color: var(--muted); }
    form.inline { display: inline; margin-left: 8px; }
    button {
        padding: 6px 12px;
        background: var(--accent);
        color: #fff;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }
    button.danger { background: #c0392b; }
    .cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin: 16px 0;
    }
    .card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 6px;
        padding: 12px 14px;
    }
    .card .label { color: var(--muted); font-size: 13px; margin-bottom: 6px; }
    .card .value { font-size: 22px; font-weight: bold; }
    .badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: bold;
    }
    .badge-critical { background: rgba(255, 107, 107, 0.2); color: #ff8787; }
    .badge-warning { background: rgba(243, 156, 18, 0.2); color: #f7b731; }
    .badge-ok { background: rgba(46, 204, 113, 0.2); color: #58d68d; }
    .assumptions {
        background: var(--surface);
        border: 1px solid var(--border);
        border-left: 3px solid var(--accent);
        padding: 12px 16px;
        margin-top: 20px;
        border-radius: 4px;
    }
    .assumptions ul { margin: 8px 0 0 18px; padding: 0; }
    .checkbox-inline { display: inline-flex; align-items: center; gap: 4px; margin-right: 10px; }
    </style>
</head>
<body>
    <h1>Облік товарів</h1>
    <nav>
        <a href="index.php">Товари</a>
        <a href="index.php?action=categories">Категорії</a>
        <a href="index.php?action=suppliers">Постачальники</a>
        <a href="index.php?action=reports">Зведений звіт</a>
        <a href="index.php?action=forecast">Прогноз поповнення</a>
    </nav>
