@props(['done', 'total', 'label'])
@if ($total > 0)
    <div {{ $attributes }}>
        <p class="muted">
            {{ $done === $total ? "Finished, {$total} of {$total} ".Str::plural('lesson', $total) : "{$done} of {$total} ".Str::plural('lesson', $total).' finished' }}
        </p>
        <div role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}"
            class="mt-2 h-1.5 max-w-xs overflow-hidden rounded-full bg-(--track)">
            <div class="fill h-full rounded-full bg-(--mark)" style="width: {{ round($done / $total * 100) }}%"></div>
        </div>
    </div>
@else
    <p {{ $attributes->class('muted') }}>No lessons yet</p>
@endif
