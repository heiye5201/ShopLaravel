<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>404 · 页面未找到 · 山海志</title>
    <link rel="stylesheet" href="/css/journal.css">
    <style>
        body { display:flex; flex-direction:column; min-height:100vh; min-height:100svh }
        header { margin:0; flex-wrap:nowrap }
        header a:last-child { display:flex; align-items:center; gap:8px; font-size:14px }
        main { display:grid; grid-template-columns:1fr 1fr; align-items:center; flex:1; gap:4%; padding:40px 3% }
        .number { font:700 clamp(130px,14vw,196px)/.92 Georgia,serif; color:var(--red); letter-spacing:-.055em; margin-left:-.03em }
        h1 { margin:24px 0 12px; font-size:clamp(30px,3.2vw,46px); letter-spacing:.04em }
        p { margin:0; font-size:16px }
        .actions { display:flex; align-items:center; gap:12px; margin-top:32px }
        .actions a { padding:12px 24px; font-weight:600; font-size:15px }
        .previous { border:1px solid #c5c9c4; border-radius:3px }
        .previous:hover { border-color:currentColor }
        .coast { width:100%; height:auto; aspect-ratio:560/520 }
        footer { margin:0; padding:18px 0; color:#65716f }
        @media (max-width:760px) {
            main { grid-template-columns:1fr; justify-items:center; align-content:center; gap:16px; text-align:center; padding:24px 0 36px }
            .coast { grid-row:1; width:min(73vw,34svh,300px) }
            .number { font-size:clamp(82px,12svh,120px) }
            h1 { font-size:28px; margin:12px 0 8px }
            p { font-size:14px; text-wrap:balance }
            .actions { margin-top:22px; justify-content:center }
            .actions a { padding:11px 18px }
        }
    </style>
</head>
<body>
<header>
    <a class="brand" href="/index"><span>山海志</span><small>SHANHAI JOURNAL</small></a>
    <a href="/index">首页 <span aria-hidden="true">↗</span></a>
</header>
<main>
    <div>
        <div class="number">404</div>
        <h1>这一页，迷航了</h1>
        <p>你要找的页面可能已移走，或是网址有误。</p>
        <div class="actions">
            <a class="join" href="/index">返回首页</a>
            <a class="previous" href="/index" hidden>返回上一页</a>
        </div>
    </div>
    <img class="coast" src="/images/journal/lighthouse.svg" alt="夕阳下，海岸灯塔为帆船指引方向">
</main>
<footer><span>山海志　 /　SHANHAI JOURNAL</span><small>404</small></footer>
<script>
    if (history.length > 1 && document.referrer && new URL(document.referrer).origin === location.origin) {
        const previous = document.querySelector('.previous');
        previous.hidden = false;
        previous.addEventListener('click', event => {
            event.preventDefault();
            history.back();
        });
    }
</script>
</body>
</html>
