@php
    $mkAdmin = \App\Services\MarkingService::isAdmin();
    $mkTabs = [
        ['entry', 'Enter marks', 'fa-pen-to-square', 'marks.entry', false],
        ['tracking', 'Tracking center', 'fa-gauge-high', 'marking.tracking', true],
        ['setup', 'Paper set-up', 'fa-sliders', 'marking.setup', true],
        ['malpractice', 'Malpractice', 'fa-user-slash', 'marking.malpractice', true],
        ['borderline', 'Borderline', 'fa-scale-balanced', 'marking.borderline', true],
    ];
@endphp
<nav class="mk-nav" aria-label="Marking center">
    @foreach ($mkTabs as [$key, $label, $icon, $route, $adminOnly])
        @if ((!$adminOnly || $mkAdmin) && Route::has($route))
            <a href="{{ route($route) }}" class="{{ ($active ?? '') === $key ? 'on' : '' }}"><i class="fa-solid {{ $icon }}"></i> {{ $label }}</a>
        @endif
    @endforeach
</nav>
