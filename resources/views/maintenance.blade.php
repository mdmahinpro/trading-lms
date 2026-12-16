<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>We are working on it — Trust Income Idea</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css'])
    <style>
        :root { color-scheme: dark; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #08080a;
            color: #e8e8ea;
            font-family: "Poppins", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            padding: 24px;
        }
        .card {
            max-width: 560px;
            width: 100%;
            text-align: center;
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 18px;
            background: #101014;
            padding: 44px 32px;
            box-shadow: 0 30px 80px rgba(0,0,0,.55);
        }
        .gold {
            background: linear-gradient(90deg, #ffdb2c, #ffa21f);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        h1 { font-size: 26px; line-height: 1.25; margin: 18px 0 12px; font-weight: 700; }
        p { color: rgba(232,232,234,.62); font-size: 14px; line-height: 1.7; margin: 0 0 10px; }
        .message {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.10);
            background: rgba(255,255,255,.04);
            color: rgba(232,232,234,.85);
            font-size: 13px;
            line-height: 1.65;
        }
        .foot { margin-top: 26px; font-size: 11px; color: rgba(232,232,234,.35); letter-spacing: .08em; text-transform: uppercase; }
        .spinner {
            width: 42px; height: 42px; margin: 0 auto;
            border: 3px solid rgba(255,219,44,.18);
            border-top-color: #ffdb2c;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <main class="card">
        <div class="spinner" role="status" aria-label="Loading"></div>

        <h1>We are <span class="gold">working on it</span></h1>

        <p>
            Thank you for your patience. We are making some improvements to the site and will be back shortly.
        </p>

        @if($message)
            <div class="message">{!! nl2br(e($message)) !!}</div>
        @endif

        <p class="foot">Trust Income Idea</p>
    </main>
</body>
</html>
