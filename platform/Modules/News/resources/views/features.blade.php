    @if ($features->isNotEmpty())
    <section>
        <h2>{{ $settings['features_title'] }} <small>FEATURES</small></h2>
        <div class="features">
            @foreach ($features as $story)
                <a href="{{ route('news.show', $story) }}">
                    <img src="{{ $story->image }}" alt="" loading="lazy">
                    <strong>{{ $story->section }}</strong>
                    <h3>{{ $story->title }}</h3>
                    <p>{{ $story->intro }}</p>
                </a>
            @endforeach
        </div>
    </section>
    @endif
