    @if ($current)
        <article>
            <strong>{{ $current->section }}　 /　{{ $current->published_at->timezone('Asia/Shanghai')->format('Y-m-d H:i') }}</strong>
            <h1>{{ $current->title }}</h1>
            <p>{{ $current->intro }}</p>
            <img src="{{ $current->image }}" alt="">
            <div class="story-body">{!! $current->body !!}</div>
        </article>
    @elseif ($home)
        @foreach ($settings['blocks'] as $block)
            @switch($block)
                @case('lead')
                    @include('news::lead')
                    @break
                @case('features')
                    @include('news::features')
                    @break
                @case('apps')
                    @include('installed-apps')
                    @break
            @endswitch
        @endforeach
        <nav class="pages"><a href="{{ route('news.index') }}">全部新闻 →</a></nav>
    @else
        <h2 class="channel">{{ $section !== '' ? $section : '全部新闻' }}</h2>
        @if ($stories->isEmpty())
            <p>暂无已发布的新闻。</p>
        @else
            @include('news::features', ['features' => $stories, 'settings' => ['features_title' => '图文专栏']])
        @endif
    @if ($stories->hasPages())
        <nav class="pages" aria-label="新闻分页">
            @if ($stories->previousPageUrl()) <a href="{{ $stories->previousPageUrl() }}">← 上一页</a> @endif
            <span>{{ $stories->currentPage() }} / {{ $stories->lastPage() }}</span>
            @if ($stories->nextPageUrl()) <a href="{{ $stories->nextPageUrl() }}">下一页 →</a> @endif
        </nav>
    @endif
    @endif
