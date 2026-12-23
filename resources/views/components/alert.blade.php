@props(['type' => 'success'])

@if(session($type))
    <div class="alert alert-{{ $type }} bg-green-50 border border-green-200 text-green-800 rounded px-4 py-3 mb-4">
        {{ session($type) }}
    </div>
@endif
