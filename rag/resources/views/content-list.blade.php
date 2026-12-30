<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title }}</title><style>@font-face{font-family:Vazirmatn;src:url('/fonts/vazir.woff2') format('woff2')}body{font-family:Vazirmatn,sans-serif;direction:rtl;background:#f5f8f6;color:#10231c;margin:0}main{max-width:1080px;margin:auto;padding:28px 18px 60px}h1{line-height:1.6}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}.card{background:#fff;border:1px solid #dbe4df;border-radius:18px;padding:18px;line-height:1.9}.card img{width:100%;height:180px;object-fit:cover;border-radius:14px}.meta{color:#5b7268}.badge{background:#e6f4ee;border-radius:999px;padding:2px 10px;font-size:13px}a{color:#0e7490;text-decoration:none;font-weight:700}</style></head><body><main>
<h1>{{ $title }}</h1>
@if($items->isEmpty())<p>{{ __('content.empty') }}</p>@endif
<div class="grid">
@foreach($items as $item)
    <article class="card">
        @if($item->cover_path)<img src="{{ $item->cover_path }}" alt="{{ $item->title }}">@endif
        <h2>{{ $item->title }} @if(str_contains($item->title, __('content.sample')))<span class="badge">{{ __('content.sample') }}</span>@endif</h2>
        @if($item->summary)<p class="meta">{{ $item->summary }}</p>@endif
        @if($item->category)<p class="meta">{{ $item->category }}</p>@endif
        <a href="{{ $item->url }}">{{ $kind === 'articles' ? __('content.read') : __('content.watch') }}</a>
    </article>
@endforeach
</div>
</main></body></html>
