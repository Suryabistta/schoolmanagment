@extends('layouts.admin')

@section('title', __('Fee Heads'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Fee Heads')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Heads')" :description="__('Fee categories such as Tuition Fee, Exam Fee, Transport, and Annual Charges.')">
        <a href="{{ route('admin.fees.heads.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add Fee Head') }}</a>
    </x-admin.page-header>

    @if ($heads->isEmpty())
        <x-admin.empty :title="__('No fee heads defined')" icon="banknotes" :action="route('admin.fees.heads.create')" :action-label="__('Add Fee Head')">
            {{ __('Define your school\'s fee heads (e.g. Monthly Tuition, Annual Fee) to build fee structures and generate invoices.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="w-20 px-4 py-3 font-medium">{{ __('Order') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Fee Head Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Frequency') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($heads as $head)
                <tr>
                    <td class="px-4 py-3 tabular-nums text-muted">{{ $head->sort_order }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.fees.heads.edit', $head) }}" class="font-medium text-ink hover:underline">{{ $head->name }}</a></td>
                    <td class="px-4 py-3 text-muted">{{ $head->frequency->label() }}</td>
                    <td class="px-4 py-3">
                        @if ($head->is_active)
                            <span class="badge badge-success">{{ __('Active') }}</span>
                        @else
                            <span class="badge badge-neutral">{{ __('Inactive') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.fees.heads.edit', $head) }}" class="link-action">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.fees.heads.destroy', $head) }}" data-confirm="{{ __('Delete this fee head?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-action text-red-700">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
