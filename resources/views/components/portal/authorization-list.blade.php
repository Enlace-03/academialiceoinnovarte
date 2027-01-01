{{-- $summary: [tipo => true|false|null]. El texto dice el estado; el color solo acompaña. --}}
@props(['summary'])
<ul class="flex flex-col gap-3">
    @foreach (\App\Modules\Identity\Support\AuthorizationSummary::LABELS as $type => $label)
        <li class="flex items-center justify-between gap-3">
            <span class="font-medium">{{ $label }}</span>
            @php [$tone, $text] = match ($summary[$type] ?? null) { true => ['green', 'Autorizado'], false => ['red', 'No autorizado'], default => ['yellow', 'Pendiente'] }; @endphp
            <x-portal.status-chip :tone="$tone">{{ $text }}</x-portal.status-chip>
        </li>
    @endforeach
</ul>
