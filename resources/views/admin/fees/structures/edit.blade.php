@extends('layouts.admin')

@section('title', __('Fee Structure'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Fee Structure')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Structure: :year', ['year' => $year?->name ?? __('No academic year')])" :description="__('Set default fee amounts in rupees per class and fee head for the selected academic year.')" />

    @if ($years)
        <form method="GET" action="{{ route('admin.fees.structures.edit') }}" class="toolbar">
            <label for="year-select" class="sr-only">{{ __('Academic Year') }}</label>
            <select id="year-select" name="year" data-auto-submit class="form-select">
                @foreach ($years as $id => $name)
                    <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-secondary">{{ __('Show') }}</button></noscript>
        </form>
    @endif

    @if (! $year)
        <x-admin.empty :title="__('No academic year found')" icon="calendar">
            {{ __('Please add or activate an academic year before setting fee structures.') }}
        </x-admin.empty>
    @elseif ($heads->isEmpty())
        <x-admin.empty :title="__('No active fee heads')" icon="banknotes" :action="route('admin.fees.heads.create')" :action-label="__('Create Fee Head')">
            {{ __('You need to create at least one active fee head before setting up the structure.') }}
        </x-admin.empty>
    @else
        <form method="POST" action="{{ route('admin.fees.structures.update') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="academic_year_id" value="{{ $year->id }}">

            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50 text-xs text-muted">
                        <tr>
                            <th scope="col" class="sticky left-0 z-10 bg-slate-50 px-4 py-3 font-medium">{{ __('Class') }}</th>
                            @foreach ($heads as $head)
                                <th scope="col" class="px-3 py-3 text-right font-medium">
                                    <span class="block whitespace-nowrap text-ink">{{ $head->name }}</span>
                                    <span class="block font-normal">{{ $head->frequency->label() }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($classes as $class)
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 bg-white px-4 py-2 font-medium whitespace-nowrap text-ink">{{ $class->label() }}</th>
                                @foreach ($heads as $head)
                                    @php
                                        $val = $amounts[$class->id . '-' . $head->id] ?? null;
                                        $display = $val ? \App\Services\Fees\Money::decimal($val) : '';
                                    @endphp
                                    <td class="px-3 py-2 text-right">
                                        <input type="text"
                                               name="amounts[{{ $class->id }}][{{ $head->id }}]"
                                               value="{{ old('amounts.'.$class->id.'.'.$head->id, $display) }}"
                                               inputmode="decimal"
                                               class="form-input ml-auto min-h-9 w-28 px-2 py-1.5 text-right tabular-nums"
                                               aria-label="{{ __(':class: :head (Rs)', ['class' => $class->label(), 'head' => $head->name]) }}"
                                               placeholder="0.00">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="form-help max-w-4xl">{{ __('Leave empty or 0 if a fee head does not apply to that class. Transport and Hostel are billed from each student\'s bus stop fare and hostel room fee; an amount entered here for them is charged to the whole class instead.') }}</p>

            <x-admin.form-actions :cancel="route('admin.fees.structures.edit', ['year' => $year->id])" :submit="__('Save Fee Structure')" />
        </form>
    @endif
@endsection
