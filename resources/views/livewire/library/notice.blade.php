@php $message = $notice ?? session('library-notice'); @endphp
@if ($message)
    <p role="status" class="rounded-[10px] border border-innov-green bg-innov-green-soft px-4 py-3 text-base font-extrabold">{{ $message }}</p>
@endif
