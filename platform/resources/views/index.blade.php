<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $current?->title ?? '城市、自然与人文' }} · 山海志</title>
    <link rel="stylesheet" href="/css/journal.css">
</head>
<body id="top">
@php
    $today = now('Asia/Shanghai');
@endphp
<header>
    <a class="brand" href="/index"><span>山海志</span><small>SHANHAI JOURNAL</small></a>
    <nav aria-label="主导航">
        <a href="/index">首页</a>
        @foreach ($sections as $name)
            <a href="{{ route('news.index', ['section' => $name]) }}">{{ $name }}</a>
        @endforeach
        @if (($showApps ?? true) && $apps->isNotEmpty())
            <a href="/index#apps">应用</a>
        @endif
    </nav>
    <div class="account">
        <time datetime="{{ $today->toDateString() }}">{{ $today->format('Y 年 n 月 j 日') }}　{{ $today->locale('zh_CN')->isoFormat('dddd') }}</time>
        @auth('reader')
            <span>{{ auth('reader')->user()->name }}</span>
            <form method="post" action="{{ route('reader.logout') }}">
                @csrf
                <button>退出登录</button>
            </form>
        @else
            <a href="{{ route('reader.login') }}">登录</a>
            <a class="join" href="{{ route('reader.register') }}">注册</a>
        @endauth
    </div>
</header>
<main>
    @isset($home)
        @include('news::feed')
    @else
        @include('installed-apps')
        @if ($apps->isEmpty())
            <p>暂无可用内容。</p>
        @endif
    @endisset
</main>
<footer>山海志　 /　SHANHAI JOURNAL</footer>
@php($onHome = request()->routeIs('index') && !request()->hasAny(['section', 'page']))
<a class="floating-home" href="{{ $onHome ? '#top' : '/index' }}"
   aria-label="{{ $onHome ? '返回顶部' : '返回首页' }}" title="{{ $onHome ? '返回顶部' : '返回首页' }}">
    <svg aria-hidden="true" width="23" height="23" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        @if ($onHome)
            <path d="M12 20V4m-7 7 7-7 7 7"/>
        @else
            <path d="M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-8H9v8H4a1 1 0 0 1-1-1Z"/>
        @endif
    </svg>
</a>
</body>
</html>
