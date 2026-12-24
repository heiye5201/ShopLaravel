<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $register ? '注册' : '登录' }} · 山海志</title>
    <link rel="stylesheet" href="/css/journal.css">
</head>
<body>
<header>
    <a class="brand" href="/index"><span>山海志</span><small>SHANHAI JOURNAL</small></a>
    <a href="/index">← 返回首页</a>
</header>
<main class="reader">
    <img src="/images/journal/rail.svg" alt="">
    <form method="post" action="{{ route($register ? 'reader.store' : 'reader.authenticate') }}">
        @csrf
        <strong>山海志　 /　读者账号</strong>
        <h1>{{ $register ? '注册账号' : '欢迎回来' }}</h1>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        @if ($register)
            <label>昵称<input name="name" autocomplete="nickname" maxlength="32" value="{{ old('name') }}" required></label>
        @endif
        <label>邮箱<input type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required></label>
        <label>密码<input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if ($register) minlength="8" maxlength="72" placeholder="至少 8 个字符" @endif required></label>
        @if ($register)
            <label>确认密码<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        @endif
        <button class="join">{{ $register ? '注册并登录' : '登录' }}</button>
        <p>{{ $register ? '已有账号？' : '还没有账号？' }}
            <a href="{{ route($register ? 'reader.login' : 'reader.register') }}">{{ $register ? '去登录' : '立即注册' }}</a>
        </p>
    </form>
</main>
</body>
</html>
