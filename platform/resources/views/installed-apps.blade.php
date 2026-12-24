    @if ($apps->isNotEmpty())
        <section id="apps">
            <h2>已安装应用 <small>APPS</small></h2>
            @foreach ($apps as $app)
                <a class="app" href="{{ $app['url'] }}">
                    <img class="app-logo" src="{{ $app['logo'] }}" alt="" width="54" height="54">
                    <strong>{{ $app['category'] }}</strong>
                    <h3>{{ $app['title'] }}</h3>
                    <p>{{ $app['description'] }}</p>
                    <span>打开应用 ↗</span>
                </a>
            @endforeach
        </section>
    @endif
