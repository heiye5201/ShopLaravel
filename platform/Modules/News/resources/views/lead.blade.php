    @if ($lead)
    <div id="lead">
        <a class="cover" href="{{ route('news.show', $lead) }}">
            <img src="{{ $lead->image }}" alt="">
            <div>
                <strong>{{ $settings['lead_title'] }}　 /　{{ $lead->section }}</strong>
                <h1>{{ $lead->title }}</h1>
                <p>{{ $lead->intro }}</p>
            </div>
        </a>
        @if ($picks->isNotEmpty())
        <aside>
            <h2>{{ $settings['picks_title'] }} <small>EDITOR’S PICKS</small></h2>
            @foreach ($picks as $story)
                <a class="pick" href="{{ route('news.show', $story) }}">
                    <em>0{{ $loop->iteration }}</em>
                    <div><strong>{{ $story->section }}</strong><h3>{{ $story->title }}</h3></div>
                </a>
            @endforeach
            @if ($showApps && $apps->isNotEmpty())
                <a class="jump" href="#apps">探索已安装应用 <span>↓</span></a>
            @endif
        </aside>
        @endif
    </div>
    @else
        <p>暂无已发布的新闻。</p>
    @endif
