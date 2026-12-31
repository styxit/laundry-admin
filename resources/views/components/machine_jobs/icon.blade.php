<span>
    @if ($showText === true && $job->completed)
        <span class="text-success"><i class="bi bi-check-circle"></i> Completed</span>
    @elseif ($showText === true && !$job->completed)
        <span><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Running</span>
    @elseif ($job->completed)
        <i class="bi bi-check-circle"></i>
    @else
        <span class="spinner-border" aria-hidden="true"></span>
    @endif
</span>
