@php
    $eff = \App\Support\LayoutPreview::effective($node, $bp);
    $kids = is_array($node['children'] ?? null) ? $node['children'] : [];
    $sum = \App\Support\LayoutPreview::summary($node);
@endphp
<div class="wf {{ $eff['visible'] ? '' : 'wf-hidden' }}" style="{{ \App\Support\LayoutPreview::css($eff['style']) }}">
    <div class="wf-tag">
        <strong>{{ $node['type'] ?? '?' }}</strong>
        <span>#{{ $node['id'] ?? '' }}</span>
        @unless ($eff['visible'])
            <em>(disembunyikan)</em>
        @endunless
        @if ($sum !== '')
            <span class="wf-sum">"{{ $sum }}"</span>
        @endif
    </div>

    @if (count($kids) > 0)
        <div style="{{ \App\Support\LayoutPreview::childrenCss($node, $bp) }}">
            @foreach ($kids as $kid)
                @if (is_array($kid))
                    @include('admin.applications.templates._node', ['node' => $kid, 'bp' => $bp])
                @endif
            @endforeach
        </div>
    @endif
</div>
