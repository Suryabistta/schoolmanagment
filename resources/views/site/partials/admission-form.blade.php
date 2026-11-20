{{-- Admission inquiry form (white card on the navy #inquiry panel). --}}
@php $bag = $errors->getBag('inquiry'); @endphp
<form method="POST" action="{{ route('admissions.inquiry') }}" class="relative mt-8 rounded-(--radius-card) bg-white p-5 text-ink sm:p-8"
      x-data="{ sending: false }" @submit="sending = true" novalidate>
    @csrf
    <x-site.spam-fields />

    @if ($bag->any())
        <div class="mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert" tabindex="-1" x-init="$el.focus()">
            {{ $bag->first('form') ?: 'Please check the highlighted fields.' }}
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-site.form-field bag="inquiry" name="guardian_name" label="Parent or guardian's name" autocomplete="name" required maxlength="100" />
        <x-site.form-field bag="inquiry" name="student_name" label="Student's name" required maxlength="100" />
        <x-site.form-field bag="inquiry" name="phone" label="Mobile number" type="tel" autocomplete="tel" inputmode="tel" required maxlength="20" placeholder="98XXXXXXXX" />
        <x-site.form-field bag="inquiry" name="email" label="Email" type="email" autocomplete="email" optional maxlength="150" help="We'll email you a copy with your reference number." />
        <div>
            <x-site.form-field bag="inquiry" name="applying_grade" label="Grade applying for" required maxlength="50" list="grade-options" placeholder="e.g. Grade 6" />
            <datalist id="grade-options">
                @foreach (['Nursery', 'LKG', 'UKG', ...array_map(fn ($g) => 'Grade '.$g, range(1, 12))] as $grade)<option value="{{ $grade }}">@endforeach
                @foreach ($programs as $program)<option value="{{ $program->name }}{{ $program->grade_range ? ' ('.$program->grade_range.')' : '' }}">@endforeach
            </datalist>
        </div>
        <x-site.form-field bag="inquiry" name="previous_school" label="Current or previous school" optional maxlength="150" />
        <div class="sm:col-span-2">
            <x-site.form-field bag="inquiry" name="message" label="Anything you'd like to ask" type="textarea" optional maxlength="2000" />
        </div>
    </div>

    <label class="mt-5 flex items-start gap-3 text-sm text-muted">
        <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="mt-0.5 size-4 rounded border-slate-300 text-brand">
        <span>I agree that {{ $site['school_name'] }} may contact me about this inquiry. My details are used only for this purpose.</span>
    </label>
    @if ($bag->first('consent'))<p class="mt-1 text-sm font-medium text-red-700">{{ $bag->first('consent') }}</p>@endif

    <button type="submit" class="btn btn-gold mt-6 w-full sm:w-auto" :disabled="sending">
        <span x-show="!sending">Send inquiry</span><span x-show="sending" x-cloak>Sending…</span>
    </button>
</form>
