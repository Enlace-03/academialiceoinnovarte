<div class="grid gap-4 md:grid-cols-2">
    @foreach ($posts as $post)
        @include('livewire.community.partials.staff-post-card')
    @endforeach
</div>
