@php
    $course = $course ?? new \App\Models\Course(['is_active' => true]);
@endphp

<x-form-input name="name" label="Name" :value="$course->name" autocomplete="off" />

<x-form-textarea name="description" label="Description" :value="$course->description" autocomplete="off" />

<x-form-input name="duration" label="Duration (weeks)" type="number" min="1" max="4294967295"
              :value="$course->duration" autocomplete="off" />

<x-form-input name="fee" label="Fee" type="number" step="0.01" min="0"
              :value="$course->fee" autocomplete="off" />

<x-form-select name="difficulty" label="Difficulty">
    @foreach(['Easy', 'Medium', 'Hard'] as $level)
        <option value="{{ $level }}" @selected(old('difficulty', $course->difficulty) === $level)>
            {{ $level }}
        </option>
    @endforeach
</x-form-select>

<div class="form-group checkbox mt-2 flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" id="is_active" name="is_active" value="1"
           @checked(old('is_active', $course->is_active))>
    <label for="is_active" class="text-sm font-medium text-gray-700">Active</label>
</div>
