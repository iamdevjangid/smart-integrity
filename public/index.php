<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$pdo = get_db();

// Redirect already logged-in users to their respective role dashboard
if (is_logged_in()) {
    $u = current_user();
    header('Location: ' . ($u['role'] === 'faculty' ? '/faculty/dashboard.php' : '/student/dashboard.php'));
    exit;
}

render_header('Sign In');
?>

<div class="grid lg:grid-cols-12 gap-8 items-start py-4">
    <!-- Left Column: Project Overview & Synopsis Architecture -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-gradient-to-br from-indigo-900 via-slate-900 to-slate-800 text-white rounded-2xl p-7 shadow-lg border border-slate-700">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-200 text-xs font-semibold mb-4">
                BCA-III Final Year Project • <?= e(UNIVERSITY_NAME) ?>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                AI-Powered Academic Plagiarism &amp; Synthetic Text Detection Portal
            </h1>
            <p class="mt-3 text-slate-300 text-sm leading-relaxed">
                <strong>Smart-Integrity</strong> combines a PHP 8 / MySQL relational portal with an asynchronous Python Flask NLP microservice to audit student assignments across two independent channels simultaneously.
            </p>

            <div class="grid sm:grid-cols-2 gap-4 mt-6">
                <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/10">
                    <div class="flex items-center gap-2 text-amber-300 font-bold text-sm">
                        <span class="w-3 h-3 rounded bg-amber-300 inline-block"></span>
                        Semantic Plagiarism Engine
                    </div>
                    <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                        Uses <strong>TF-IDF Vectorization</strong> and <strong>Cosine Similarity</strong> against the local institutional repository to catch direct &amp; paraphrased peer copying.
                    </p>
                </div>
                <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/10">
                    <div class="flex items-center gap-2 text-rose-300 font-bold text-sm">
                        <span class="w-3 h-3 rounded bg-rose-400 inline-block"></span>
                        Synthetic AI Text Engine
                    </div>
                    <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                        Computes statistical <strong>Perplexity</strong> and <strong>Burstiness</strong> variance (σ²) across sentences to identify LLM-generated writing.
                    </p>
                </div>
            </div>

            <div class="mt-6 pt-5 border-t border-white/10 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-300">
                <div>Submitted by: <strong class="text-white">Harshika Guhe</strong> (BCA-III)</div>
                <div>Guide: <strong class="text-white">Prof. Bhagyesh Malkan</strong></div>
                <div>College: <strong class="text-white"><?= e(COLLEGE_NAME) ?>, MIHAN</strong></div>
            </div>
        </div>

        <!-- Quick Demo Credentials Card for Faculty Presentation -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">One-Click Demo Accounts (For Live Review)</h2>
                <span class="text-xs text-slate-500">Password: <code class="font-mono-code bg-slate-100 px-1.5 py-0.5 rounded">Password@123</code></span>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <button type="button" onclick="fillLogin('malkan@citypride.edu', 'Password@123')"
                        class="text-left p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 transition group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-indigo-700">Faculty Login</span>
                        <span class="text-xs text-indigo-600 group-hover:translate-x-0.5 transition">Auto-fill →</span>
                    </div>
                    <div class="font-bold text-slate-900 mt-1">Prof. Bhagyesh Malkan</div>
                    <div class="text-xs text-slate-600 font-mono-code">malkan@citypride.edu</div>
                </button>

                <button type="button" onclick="fillLogin('harshika@citypride.edu', 'Password@123')"
                        class="text-left p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 transition group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-emerald-700">Student Login</span>
                        <span class="text-xs text-emerald-600 group-hover:translate-x-0.5 transition">Auto-fill →</span>
                    </div>
                    <div class="font-bold text-slate-900 mt-1">Harshika Guhe (BCA-III)</div>
                    <div class="text-xs text-slate-600 font-mono-code">harshika@citypride.edu</div>
                </button>
            </div>
        </div>
    </div>

    <!-- Right Column: Secure Login Card -->
    <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-7 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900">Sign In to Smart-Integrity</h2>
            <p class="text-sm text-slate-500 mt-1">Role-based access for Students and Faculty evaluators.</p>

            <form action="/login.php" method="POST" class="mt-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Institutional Email</label>
                    <input type="email" id="email" name="email" required placeholder="name@citypride.edu"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
                    Sign In to Portal
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200 text-center text-sm text-slate-600">
                New student or faculty member?
                <a href="/register.php" class="font-semibold text-indigo-600 hover:text-indigo-700">Create an account</a>
            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
    document.getElementById('email').focus();
}
</script>

<?php render_footer(); ?>
