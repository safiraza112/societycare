@props(['title', 'subtitle' => null, 'crumbs' => []])
<div class="page-header">
    <div class="min-w-0">
        @if ($crumbs)
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    @foreach ($crumbs as $label => $url)
                        @if ($url)
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @if (isset($actions))
        <div class="d-flex flex-wrap gap-2 align-items-center">{{ $actions }}</div>
    @endif
</div>
