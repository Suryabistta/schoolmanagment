{{--
    Date picker in Bikram Sambat (with an AD switch). Posts the AD value the server expects in a hidden input
    named $name: "Y-m-d", or "Y-m-d\TH:i" with :time="true" (same as <input type="datetime-local">).
    Typed BS dates and the calendar use the conversion library's month lengths (NepaliDate::calendar(), see
    resources/js/bs-date.js). The starting calendar follows the school's date display setting; the staff
    member's own BS/AD choice is remembered in this browser.

    layout: "stacked" (label above, help below), "inline" (filter bars: small label beside the box),
    "bare" (table cells: the label is for screen readers only).
    submit: submit the surrounding form as soon as a date is chosen (GET filter bars).
    posts: "ad" (default) or "bs" for the few forms whose server reads BS text (homework's *_bs fields);
    with "bs", $value and old input are BS "Y-m-d" too.
--}}
@props(['name', 'label', 'value' => null, 'help' => null, 'required' => false, 'time' => false, 'submit' => false, 'layout' => 'stacked', 'posts' => 'ad'])
@php
    $id = $attributes->get('id') ?? 'f-'.trim(str_replace(['[', ']', '.'], '-', $name), '-');
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($errorKey, $value);
    if ($posts === 'bs' && is_string($current)) {
        $current = \App\Support\NepaliDate::toAd($current);
    } elseif (is_string($current) && trim($current) !== '') {
        try {
            $current = \Illuminate\Support\Carbon::parse($current);
        } catch (\Throwable) {
            $current = null;
        }
    }
    $current = $current instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($current) : null;
    $ad = $current?->format('Y-m-d');
    $clock = $time && $current ? $current->format('H:i') : '';
    $bsText = $current ? (\App\Support\NepaliDate::bs($current, 'Y-m-d') ?? '') : '';
    $posted = match (true) {
        ! $ad => '',
        $posts === 'bs' => $bsText,
        (bool) $time => $ad.'T'.$clock,
        default => $ad,
    };
    $startMode = (current_school() ? setting('date_display', 'both') : 'both') === 'ad' ? 'ad' : 'bs';
    $nepali = app()->getLocale() === 'ne';
    $small = $layout !== 'stacked';
@endphp
@once
    @php
        $months = collect(range(1, 12));
        $sunday = \Illuminate\Support\Carbon::create(2026, 11, 1)->locale(app()->getLocale());
        $calendarData = [
            ...\App\Support\NepaliDate::calendar(),
            'i18n' => [
                'devanagari' => $nepali,
                'bs' => $nepali ? 'वि.सं.' : 'BS',
                'ad' => $nepali ? 'ई.सं.' : 'AD',
                'bsMonths' => $months->map(fn ($m) => \App\Services\Fees\BsCalendar::monthName($m))->all(),
                'adMonths' => $months->map(fn ($m) => \Illuminate\Support\Carbon::create(2026, $m, 1)->locale(app()->getLocale())->translatedFormat('M'))->all(),
                'weekdays' => collect(range(0, 6))->map(fn ($d) => $sunday->copy()->addDays($d)->translatedFormat('l'))->all(),
                'invalid' => __('Not a BS date. Write it as YYYY-MM-DD, for example 2083-08-11.'),
            ],
        ];
    @endphp
    <script type="application/json" id="bs-calendar" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">@json($calendarData)</script>
@endonce
<div x-data="bsDate(@js(['ad' => $ad, 'time' => $clock, 'withTime' => (bool) $time, 'required' => (bool) $required, 'submit' => (bool) $submit, 'mode' => $startMode, 'posts' => $posts]))"
     @admin-date-mode.window="mode = $event.detail; error = ''; $refs.text?.setCustomValidity('')"
     @click.outside="close(false)" @keydown.escape="close()"
     {{ $attributes->except('id')->class(['relative', 'flex flex-wrap items-center gap-x-2 gap-y-1' => $layout === 'inline']) }}>
    @php
        $switchButtons = [['bs', $nepali ? 'वि.सं.' : 'BS', __('Bikram Sambat')], ['ad', $nepali ? 'ई.सं.' : 'AD', __('Gregorian (AD)')]];
    @endphp
    {{-- Stacked: the BS | AD switch sits at the end of the label row, so date and time share one line on phones. --}}
    <div @class(['mb-1.5 flex items-end justify-between gap-2' => $layout === 'stacked', 'contents' => $layout !== 'stacked'])>
        <label for="{{ $id }}" :for="mode === 'bs' ? @js($id) : @js($id.'-ad')" @class(['form-label mb-0' => $layout === 'stacked', 'text-xs text-muted' => $layout === 'inline', 'sr-only' => $layout === 'bare'])>
            {{ $label }}
            @if ($required)<span class="text-red-600" aria-hidden="true">*</span>@endif
        </label>
        @if ($layout === 'stacked')
            <div class="segmented shrink-0 py-0.5" role="group" aria-label="{{ __('Calendar') }}">
                @foreach ($switchButtons as [$mode, $short, $long])
                    <button type="button" @click="setMode(@js($mode))" :aria-pressed="(mode === @js($mode)).toString()" aria-pressed="{{ $startMode === $mode ? 'true' : 'false' }}" title="{{ $long }}">{{ $short }}</button>
                @endforeach
            </div>
        @endif
    </div>
    <input type="hidden" name="{{ $name }}" :value="value" value="{{ $posted }}">

    {{-- With a time, date and time share a row while the date fits (10rem); in a narrow column the time wraps below. --}}
    <div x-ref="anchor" @class(['flex min-w-0 items-stretch gap-2', 'flex-wrap' => $layout === 'bare' || $time])>
        <div :class="mode === 'bs' ? '' : 'hidden'" @class(['relative', 'min-w-0 flex-1' => $layout === 'stacked', 'basis-40' => $layout === 'stacked' && $time, 'w-36 shrink-0' => $small])>
            <input id="{{ $id }}" x-ref="text" type="text" inputmode="numeric" autocomplete="off" maxlength="10"
                   x-model="text" @input="typed()" @change="typed(true); changed()" value="{{ $bsText }}"
                   :required="required && mode === 'bs'" @if ($required && $startMode === 'bs') required @endif
                   placeholder="{{ __('YYYY-MM-DD') }}" aria-describedby="{{ $id }}-hint"
                   @error($errorKey) aria-invalid="true" @enderror :aria-invalid="error ? 'true' : null"
                   @class(['form-input pr-10 tabular-nums', 'text-xs' => $small])>
            <button type="button" x-ref="trigger" @click="toggle()" :aria-expanded="open.toString()" aria-haspopup="dialog" aria-controls="{{ $id }}-calendar"
                    class="absolute inset-y-0 right-0 grid w-9 place-items-center rounded-r-(--radius-control) text-muted hover:text-ink active:scale-95 motion-safe:transition-transform"
                    aria-label="{{ __('Choose :label from the BS calendar', ['label' => $label]) }}">
                <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
            </button>
        </div>
        <input id="{{ $id }}-ad" type="date" x-model="adIso" @change="changed()" value="{{ $ad }}" x-cloak
               :class="mode === 'ad' ? '' : 'hidden'" :required="required && mode === 'ad'"
               aria-describedby="{{ $id }}-hint" @error($errorKey) aria-invalid="true" @enderror
               @class(['form-input', 'min-w-0 flex-1' => $layout === 'stacked', 'basis-40' => $layout === 'stacked' && $time, 'w-40 shrink-0 text-xs' => $small])>
        @if ($time)
            <label for="{{ $id }}-time" class="sr-only">{{ __(':label (time)', ['label' => $label]) }}</label>
            <input id="{{ $id }}-time" type="time" x-model="time" value="{{ $clock }}" @if ($required) required @endif
                   @class(['form-input w-32 shrink-0 tabular-nums', 'text-xs' => $small])>
        @endif
        @if ($layout !== 'stacked')
            <div class="segmented shrink-0" role="group" aria-label="{{ __('Calendar') }}">
                @foreach ($switchButtons as [$mode, $short, $long])
                    <button type="button" @click="setMode(@js($mode))" :aria-pressed="(mode === @js($mode)).toString()" aria-pressed="{{ $startMode === $mode ? 'true' : 'false' }}" title="{{ $long }}">{{ $short }}</button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Inline (filter bars): the hint takes its own line without widening the field (w-0 min-w-full). --}}
    <p id="{{ $id }}-hint" @class(['tabular-nums', 'form-help' => ! $small, 'text-2xs text-muted' => $small, 'w-0 min-w-full' => $layout === 'inline', 'w-full' => $layout === 'bare']) :class="error ? 'text-red-600' : ''" aria-live="polite" x-text="hint"></p>
    @if ($help)<p @class(['form-help', 'w-0 min-w-full' => $layout === 'inline'])>{{ $help }}</p>@endif
    @error($errorKey)<p class="form-error">{{ $message }}</p>@enderror

    {{-- Calendar: one BS month, Sunday first; each day also shows its AD day in the corner. --}}
    <div id="{{ $id }}-calendar" x-ref="popover" x-show="open" x-cloak role="dialog" aria-modal="false" aria-label="{{ __('BS calendar') }}"
         x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
         :style="popStyle"
         class="menu-panel fixed z-50 w-72 max-w-[calc(100vw-1rem)] origin-top p-3">
        <div class="flex items-center gap-1">
            <button type="button" @click="shiftMonth(-1); focusCell()" class="btn-icon" aria-label="{{ __('Previous month') }}"><x-heroicon-m-chevron-left class="size-5" aria-hidden="true" /></button>
            <label for="{{ $id }}-month" class="sr-only">{{ __('Month') }}</label>
            <select id="{{ $id }}-month" x-model.number="viewMonth" @change="jump()" class="form-select min-w-0 flex-1 py-1 text-sm">
                <template x-for="(name, index) in t?.i18n.bsMonths ?? []" :key="index">
                    <option :value="index + 1" x-text="name" :selected="index + 1 === viewMonth"></option>
                </template>
            </select>
            <label for="{{ $id }}-year" class="sr-only">{{ __('Year') }}</label>
            <select id="{{ $id }}-year" x-model.number="viewYear" @change="jump()" class="form-select w-24 py-1 text-sm tabular-nums">
                <template x-for="year in years" :key="year">
                    <option :value="year" x-text="digits(year)" :selected="year === viewYear"></option>
                </template>
            </select>
            <button type="button" @click="shiftMonth(1); focusCell()" class="btn-icon" aria-label="{{ __('Next month') }}"><x-heroicon-m-chevron-right class="size-5" aria-hidden="true" /></button>
        </div>
        <table class="mt-2 w-full table-fixed text-center text-sm" @keydown="keydown($event)">
            <thead>
                <tr>
                    <template x-for="(name, index) in t?.i18n.weekdays ?? []" :key="index">
                        <th scope="col" class="pb-1 text-2xs font-medium text-muted" :class="index === 6 ? 'text-red-700' : ''"><abbr :title="name" x-text="name.slice(0, {{ $nepali ? 3 : 2 }})" class="no-underline"></abbr></th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <template x-for="(week, w) in weeks" :key="viewYear + '-' + viewMonth + '-' + w">
                    <tr>
                        <template x-for="(cell, c) in week" :key="c">
                            <td class="p-0.5">
                                <template x-if="cell !== null">
                                    <button type="button" :data-day="cell" @click="pick(cell)" :tabindex="cell === focusDay ? 0 : -1"
                                            :aria-label="cellLabel(cell)" :aria-pressed="(cell === day).toString()" :aria-current="isToday(cell) ? 'date' : null"
                                            class="calendar-day" :class="{ 'is-selected': cell === day, 'is-today': isToday(cell), 'text-red-700': c === 6 && cell !== day }">
                                        <span x-text="bsDayOf(cell)"></span>
                                        <span class="calendar-day-ad" x-text="adDayOf(cell)" aria-hidden="true"></span>
                                    </button>
                                </template>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
        <div class="mt-2 flex items-center justify-between gap-2 border-t border-line pt-2 text-sm">
            <button type="button" @click="pickToday()" class="link-action">{{ __('Today') }}</button>
            <div class="flex gap-3">
                @unless ($required)<button type="button" @click="clear()" class="link-action text-muted">{{ __('Clear') }}</button>@endunless
                <button type="button" @click="close()" class="link-action">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
