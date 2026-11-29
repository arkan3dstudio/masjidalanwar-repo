{{-- Isi teks kaya dari editor admin. RichContentRenderer menyaring HTML berbahaya (aman dari XSS). --}}
@props(['html'])

@if (filled($html))
    <div {{ $attributes->merge(['class' => 'prose prose-slate max-w-none prose-headings:text-brand-900 prose-a:text-brand-700 prose-img:rounded-xl']) }}>
        {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($html) }}
    </div>
@endif
