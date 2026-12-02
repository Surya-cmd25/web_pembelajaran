@props(['text' => '', 'spacing' => 'space-y-2'])

@php
    // Group lines into paragraphs and lists so numbered/bulleted items typed by the teacher keep a hanging indent.
    // Lists keep the teacher's own markers (1. / a) / -). A blank line always starts a new block.
    $blocks = [];
    $open = false;

    // **tebal**, *miring* / _miring_ via CommonMark; raw HTML is escaped and javascript: links are dropped.
    $inline = fn (string $value) => trim(Illuminate\Support\Str::inlineMarkdown($value, [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
    ]));

    foreach (preg_split('/\R/u', trim((string) $text)) as $line) {
        $line = trim($line);

        if ($line === '') {
            $open = false;
            continue;
        }

        if (preg_match('/^(\d{1,3}[.)]|[a-zA-Z][.)]|\(\w{1,3}\))\s+(.+)$/u', $line, $m)) {
            [$kind, $marker, $body] = ['ol', $m[1], $m[2]];
        } elseif (preg_match('/^[-*•]\s+(.+)$/u', $line, $m)) {
            [$kind, $marker, $body] = ['ul', '•', $m[1]];
        } else {
            [$kind, $marker, $body] = ['p', null, $line];
        }

        if ($open && $blocks[array_key_last($blocks)]['kind'] === $kind) {
            $blocks[array_key_last($blocks)]['items'][] = [$marker, $body];
        } else {
            $blocks[] = ['kind' => $kind, 'items' => [[$marker, $body]]];
        }
        $open = true;
    }
@endphp

<div {{ $attributes->merge(['class' => $spacing.' break-words [&_strong]:font-bold [&_a]:underline']) }}>
    @foreach ($blocks as $block)
        @if ($block['kind'] === 'p')
            <p>
                @foreach ($block['items'] as [$marker, $body])
                    {!! $inline($body) !!}@if (! $loop->last)<br>@endif
                @endforeach
            </p>
        @else
            <{{ $block['kind'] }} class="space-y-1 pl-1" role="list">
                @foreach ($block['items'] as [$marker, $body])
                    <li class="flex gap-2">
                        <span class="shrink-0 min-w-[1.5rem] tabular-nums">{{ $marker }}</span>
                        <span class="min-w-0 flex-1">{!! $inline($body) !!}</span>
                    </li>
                @endforeach
            </{{ $block['kind'] }}>
        @endif
    @endforeach
</div>
