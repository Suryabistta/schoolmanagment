{{--
    Searchable student picker (a combobox): type a name, admission number or guardian phone, pick with the
    arrow keys and Enter (or tap). Posts the chosen student's id in a hidden input named $name.
    $for names the form (library, hostel, transport, outpass), which decides whose students are offered
    (App\Http\Controllers\Admin\School\StudentSearchController). Validate the id server-side as usual.
--}}
@props(['name' => 'student_id', 'label' => null, 'for' => 'students', 'value' => null, 'required' => false, 'help' => null])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $current = old($name, $value);
@endphp
<div x-data="studentPicker({
        url: @js(route('admin.students.search', ['for' => $for])),
        id: @js($id),
        value: @js($current ? (int) $current : null),
        required: @js((bool) $required),
        messages: @js([
            'short' => __('Type at least 2 letters or digits.'),
            'none' => __('No student found. Try the admission number.'),
            'found' => __(':count found. Use the up and down arrows, then Enter.'),
            'failed' => __('Search did not work. Check the connection and try again.'),
            'choose' => __('Choose a student from the list.'),
            'chosen' => __('Chosen:'),
        ]),
     })" @click.outside="close()" {{ $attributes->merge(['class' => 'relative']) }}>
    <label for="{{ $id }}-search" class="form-label">
        {{ $label ?? __('Student') }}
        @if ($required)<span class="text-red-600" aria-hidden="true">*</span>@endif
    </label>
    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''" value="{{ $current }}">

    <div x-show="selected" x-cloak class="flex items-center justify-between gap-3 rounded-(--radius-control) border border-slate-300 bg-surface px-3 py-2 text-sm">
        <span class="min-w-0">
            <span class="block truncate font-medium text-ink" x-text="selected?.name"></span>
            <span class="block truncate text-xs text-muted" x-text="selected ? [selected.admission_no, selected.class].filter(Boolean).join(' · ') : ''"></span>
        </span>
        <button type="button" class="link-action shrink-0" @click="clear()">{{ __('Change') }}</button>
    </div>

    <div x-show="!selected">
        <input id="{{ $id }}-search" x-ref="search" type="search" autocomplete="off" maxlength="50"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-list" :aria-expanded="open.toString()"
               :aria-activedescendant="active >= 0 ? `{{ $id }}-opt-${active}` : null"
               aria-describedby="{{ $id }}-status @if ($help){{ $id }}-help @endif"
               :required="required && !selected" @error($name) aria-invalid="true" @enderror
               placeholder="{{ __('Name, admission no. or guardian phone') }}"
               x-model="query" @input.debounce.300ms="search()" @focus="results.length && (open = true)"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter="if (open && active >= 0) { $event.preventDefault(); choose(active) }" @keydown.escape="close()"
               class="form-input">
        <div x-show="loading && !open" x-cloak x-transition.opacity.duration.150ms class="menu-panel absolute inset-x-0 z-30 mt-1 space-y-3 px-3 py-3" aria-hidden="true">
            @foreach ([60, 45, 70] as $width)
                <div><div class="skeleton h-3.5" style="width: {{ $width }}%"></div><div class="skeleton mt-1.5 h-2.5 w-1/3"></div></div>
            @endforeach
        </div>
        <ul id="{{ $id }}-list" role="listbox" aria-label="{{ $label ?? __('Student') }}" x-show="open" x-cloak
            x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
            class="menu-panel absolute inset-x-0 z-30 mt-1 max-h-72 origin-top overflow-y-auto py-1">
            <template x-for="(student, index) in results" :key="student.id">
                <li :id="`{{ $id }}-opt-${index}`" role="option" :aria-selected="(index === active).toString()"
                    @mousedown.prevent="choose(index)" @mouseenter="active = index"
                    :class="index === active ? 'bg-brand-50' : ''" class="cursor-pointer px-3 py-2 text-sm">
                    <span class="block font-medium text-ink" x-text="student.name"></span>
                    <span class="block text-xs text-muted" x-text="[student.admission_no, student.class].filter(Boolean).join(' · ')"></span>
                </li>
            </template>
        </ul>
    </div>
    <p id="{{ $id }}-status" class="form-help" aria-live="polite" x-text="status"></p>
    @if ($help)<p id="{{ $id }}-help" class="form-help">{{ $help }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
