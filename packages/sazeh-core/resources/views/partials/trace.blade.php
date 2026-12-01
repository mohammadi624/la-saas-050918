<div class="card">
    <h2>
        <span class="card-ic" aria-hidden="true">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        </span>
        <span>چرا این صفحه پس از ورود باز شد؟</span>
    </h2>
    <p class="desc">ترتیب انتخاب صفحهٔ شروع بر اساس نقش شما:</p>
    <ol class="trace" style="margin:0;padding-right:18px">
    @foreach ($trace as $t)
        <li class="{{ $t['status'] }}"><b>{{ $t['label'] }}</b>@if ($t['target']) <code>{{ $t['target'] }}</code>@endif — {{ $t['message'] }}</li>
    @endforeach
    </ol>
</div>
