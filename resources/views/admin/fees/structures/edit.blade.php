@extends('layouts.admin')

@section('title', __('Fee Structure'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Fee Structure')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Fee Structure: :year', ['year' => $year?->name ?? __('No academic year')]) }}</h1>
            <p class="text-sm text-muted">{{ __('Set default fee amounts in rupees per class and fee head for the selected academic year.') }}</p>
        </div>
        <form method="GET" action="{{ route('admin.fees.structures.edit') }}" class="flex items-center gap-2">
            <label for="year-select" class="text-xs font-medium text-muted">{{ __('Academic Year:') }}</label>
            <select id="year-select" name="year" onchange="this.form.submit()" class="form-input w-auto text-sm">
                @foreach ($years as $id => $name)
                    <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @include('admin.fees._nav')

    @if (! $year)
        <x-admin.empty :title="__('No academic year found')" icon="calendar">
            {{ __('Please add or activate an academic year before setting fee structures.') }}
        </x-admin.empty>
    @elseif ($heads->isEmpty())
        <x-admin.empty :title="__('No active fee heads')" icon="banknotes">
            {{ __('You need to create at least one active fee head before setting up the structure.') }}
            <div class="mt-4">
                <a href="{{ route('admin.fees.heads.create') }}" class="btn btn-primary">{{ __('Create Fee Head') }}</a>
            </div>
        </x-admin.empty>
    @else
        <form method="POST" action="{{ route('admin.fees.structures.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="academic_year_id" value="{{ $year->id }}">

            <div class="panel overflow-hidden mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-medium text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3 sticky left-0 bg-surface z-10">{{ __('Class') }}</th>
                                @foreach ($heads as $head)
                                    <th scope="col" class="px-3 py-3 text-right">
                                        <span class="block text-ink font-semibold">{{ $head->name }}</span>
                                        <span class="block text-xs font-normal text-muted capitalize">{{ $head->frequency->label() }}</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($classes as $class)
                                <tr class="hover:bg-surface/50">
                                    <th scope="row" class="px-4 py-2.5 font-medium text-ink sticky left-0 bg-white z-10 whitespace-nowrap">
                                        {{ $class->label() }}
                                    </th>
                                    @foreach ($heads as $head)
                                        @php
                                            $val = $amounts[$class->id . '-' . $head->id] ?? null;
                                            $display = $val ? \App\Services\Fees\Money::decimal($val) : '';
                                        @endphp
                                        <td class="px-2 py-1.5 text-right">
                                            <input type="text"
                                                   name="amounts[{{ $class->id }}][{{ $head->id }}]"
                                                   value="{{ old('amounts.'.$class->id.'.'.$head->id, $display) }}"
                                                   class="form-input text-right text-xs w-24 ml-auto py-1 px-2"
                                                   aria-label="{{ __(':class: :head (Rs)', ['class' => $class->label(), 'head' => $head->name]) }}"
                                                   placeholder="0.00">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line bg-surface p-4 flex items-center justify-between">
                    <p class="text-xs text-muted">{{ __('Leave empty or 0 if a fee head does not apply to that class. Transport and Hostel are billed from each student\'s bus stop fare and hostel room fee; an amount entered here for them is charged to the whole class instead.') }}</p>
                    <button type="submit" class="btn btn-primary">{{ __('Save Fee Structure') }}</button>
                </div>
            </div>
        </form>
    @endif
@endsection
