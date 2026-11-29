@props(['id' => 'sos-confirm', 'title' => 'Are you sure?', 'message' => 'This action cannot be undone.', 'confirmLabel' => 'Confirm', 'confirmVariant' => 'danger', 'formAction' => null, 'formMethod' => 'POST'])
<x-sos-modal :id="$id" :title="$title">
    <p class="mb-0">{{ $message }}</p>
    {{ $slot }}
    <x-slot:footer>
        <button type="button" class="sos-btn sos-btn-secondary sos-btn-md" data-bs-dismiss="modal">Cancel</button>
        @if($formAction)
            <form action="{{ $formAction }}" method="POST" class="d-inline m-0">
                @csrf
                @if(strtoupper($formMethod) !== 'POST') @method($formMethod) @endif
                <button type="submit" class="sos-btn sos-btn-{{ $confirmVariant }} sos-btn-md">{{ $confirmLabel }}</button>
            </form>
        @else
            <button type="button" class="sos-btn sos-btn-{{ $confirmVariant }} sos-btn-md" data-confirm-submit data-bs-dismiss="modal">{{ $confirmLabel }}</button>
        @endif
    </x-slot:footer>
</x-sos-modal>
