<x-kriyadesa-layout>
    @if (isset($header))
        <div class="mb-6">
            {{ $header }}
        </div>
    @endif
    {{ $slot }}
</x-kriyadesa-layout>
