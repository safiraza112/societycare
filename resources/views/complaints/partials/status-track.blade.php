{{-- Horizontal progress: Pending → Assigned → In Progress → Resolved → Closed --}}
@php $current = $complaint->status->step(); @endphp
<ol class="status-track">
    @foreach (\App\Enums\ComplaintStatus::cases() as $s)
        <li class="{{ $s->step() <= $current ? 'done' : '' }} {{ $s->step() === $current ? 'current' : '' }}">
            <span class="dot"><i class="bi {{ $s->step() < $current ? 'bi-check-lg' : $s->icon() }}"></i></span>
            {{ $s->label() }}
        </li>
    @endforeach
</ol>
