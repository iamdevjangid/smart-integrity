<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/nlp_client.php';

function render_header(string $title = 'Portal', string $activeNav = ''): void
{
    $user = current_user();
    $flash = get_flash();
    $nlp = nlp_health();
    $dbLabel = $GLOBALS['ACTIVE_DB_LABEL'] ?? 'Database Connected';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <!-- Top Institutional Bar -->
    <div class="bg-slate-900 text-slate-300 text-xs py-1.5 px-4 no-print">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-white"><?= e(COLLEGE_NAME) ?></span>
                <span class="text-slate-500">|</span>
                <span><?= e(DEPARTMENT_NAME) ?></span>
                <span class="hidden md:inline text-slate-500">|</span>
                <span class="hidden md:inline"><?= e(UNIVERSITY_NAME) ?></span>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-slate-800 text-slate-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                    <?= e($dbLabel) ?>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded <?= $nlp['online'] ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-rose-950 text-rose-300 border border-rose-800' ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?= $nlp['online'] ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' ?>"></span>
                    NLP Engine: <?= $nlp['online'] ? 'Online (:5000)' : 'Offline' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Main Navbar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="<?= $user ? ($user['role'] === 'faculty' ? '/faculty/dashboard.php' : '/student/dashboard.php') : '/index.php' ?>" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-sm group-hover:bg-indigo-700 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-lg font-extrabold tracking-tight text-slate-900 leading-none"><?= e(APP_NAME) ?></div>
                    <div class="text-[11px] font-medium text-slate-500 mt-0.5">Academic Plagiarism &amp; AI Text Detection</div>
                </div>
            </a>

            <?php if ($user): ?>
            <nav class="hidden sm:flex items-center gap-1">
                <?php if ($user['role'] === 'faculty'): ?>
                    <a href="/faculty/dashboard.php" class="px-3 py-2 rounded-lg text-sm font-medium <?= $activeNav === 'dashboard' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                        Faculty Dashboard
                    </a>
                    <a href="/faculty/quick_scan.php" class="px-3 py-2 rounded-lg text-sm font-medium <?= $activeNav === 'quick_scan' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                        Live Quick Analyzer
                    </a>
                <?php else: ?>
                    <a href="/student/dashboard.php" class="px-3 py-2 rounded-lg text-sm font-medium <?= $activeNav === 'dashboard' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                        Student Portal
                    </a>
                <?php endif; ?>
            </nav>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-sm font-semibold text-slate-800"><?= e($user['full_name']) ?></div>
                    <div class="text-xs text-slate-500 flex items-center justify-end gap-1.5">
                        <span class="uppercase px-1.5 py-0.5 rounded text-[10px] font-bold <?= $user['role'] === 'faculty' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' ?>">
                            <?= e($user['role']) ?>
                        </span>
                        <?php if (!empty($user['roll_or_emp_id'])): ?>
                            <span><?= e($user['roll_or_emp_id']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="/logout.php" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                    Sign Out
                </a>
            </div>
            <?php else: ?>
            <div class="flex items-center gap-2">
                <a href="/index.php" class="px-3.5 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">Login</a>
                <a href="/register.php" class="px-4 py-2 rounded-lg text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm">Register</a>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flash): ?>
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 no-print">
        <div class="rounded-xl px-4 py-3 text-sm font-medium flex items-center justify-between border <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' ?>">
            <span><?= e($flash['message']) ?></span>
            <button onclick="this.parentElement.remove()" class="ml-4 text-xs opacity-60 hover:opacity-100">✕</button>
        </div>
    </div>
    <?php endif; ?>

    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6">
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="bg-white border-t border-slate-200 mt-auto py-5 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <div>
                <strong class="text-slate-700"><?= e(APP_NAME) ?></strong> — <?= e(APP_SUBTITLE) ?> (AY <?= e(ACADEMIC_YEAR) ?>)
            </div>
            <div>
                Developed by <strong class="text-slate-700">Harshika Guhe</strong> (BCA-III) • Guided by <strong class="text-slate-700">Prof. Bhagyesh Malkan</strong> • <?= e(COLLEGE_NAME) ?>, Nagpur
            </div>
        </div>
    </footer>
</body>
</html>
    <?php
}

function risk_badge_html(float $plag, float $ai): string
{
    $peak = max($plag, $ai);
    if ($peak > 30.0) {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>High Risk (&gt;30%)</span>';
    }
    if ($peak >= 15.0) {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Moderate (15–30%)</span>';
    }
    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Low Risk (&lt;15%)</span>';
}
