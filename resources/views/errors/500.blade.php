<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>৫০০ — সাময়িক কারিগরি ত্রুটি</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root { --bg: #f4f5f7; --card: #ffffff; --ink: #111827; --muted: #4b5563; --line: #e5e7eb; --crimson: #d31c23; }
        .dark { --bg: #12151b; --card: #1b2028; --ink: #f3f4f6; --muted: #9ca3af; --line: #2a303c; --crimson: #e12d35; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Noto Serif Bengali', system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--ink); display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 20px; }
        .card { max-width: 480px; width: 100%; background: var(--card); border: 1px solid var(--line); border-radius: 16px; overflow: hidden; text-align: center; box-shadow: 0 8px 30px rgba(0,0,0,0.06); }
        .bar { height: 5px; background: linear-gradient(90deg, var(--crimson), #f59e0b); }
        .body { padding: 36px 28px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; background: rgba(211,28,35,0.12); color: var(--crimson); font-size: 12px; font-weight: 700; margin-bottom: 14px; }
        .code { font-size: 64px; font-weight: 800; color: var(--crimson); margin: 0 0 8px; line-height: 1; }
        h1 { font-size: 24px; margin: 0 0 10px; line-height: 1.35; }
        p { font-size: 14px; color: var(--muted); line-height: 1.65; margin: 0 0 24px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn { display: inline-block; text-decoration: none; font-weight: 700; font-size: 14px; padding: 10px 20px; border-radius: 8px; border: 1px solid transparent; cursor: pointer; transition: transform 150ms ease-out, opacity 150ms ease; }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--crimson); color: #fff; }
        .btn-secondary { background: transparent; color: var(--ink); border-color: var(--line); }
    </style>
</head>
<body>
    <div class="card">
        <div class="bar"></div>
        <div class="body">
            <span class="badge">HTTP 500</span>
            <p class="code">৫০০</p>
            <h1>সাময়িক কারিগরি ত্রুটি</h1>
            <p>সার্ভারে সাময়িক সমস্যা দেখা দিয়েছে। আমাদের কারিগরি দল বিষয়টি দেখছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।</p>
            <div class="actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-primary">পুনরায় চেষ্টা করুন</button>
                <a href="/" class="btn btn-secondary">প্রচ্ছদে ফিরে যান</a>
            </div>
        </div>
    </div>
</body>
</html>
