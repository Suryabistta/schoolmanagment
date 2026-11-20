@extends('layouts.admin')

@section('title', 'Fee Heads')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Fee Heads']]" />
@endsection

@section('content')
    <x-admin.page-header title="Fee Heads" description="Fee categories such as Tuition Fee, Exam Fee, Transport, and Annual Charges.">
        <a href="{{ route('admin.fees.heads.create') }}" class="btn btn-primary">
            <x-heroicon-o-plus class="size-4" aria-hidden="true" />
            <span>Add Fee Head</span>
        </a>
    </x-admin.page-header>

    @include('admin.fees._nav')

    @if ($heads->isEmpty())
        <x-admin.empty title="No fee heads defined" icon="banknotes">
            Define your school's fee heads (e.g. Monthly Tuition, Annual Fee) to build fee structures and generate invoices.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Order</th>
                            <th scope="col" class="px-4 py-3">Fee Head Name</th>
                            <th scope="col" class="px-4 py-3">Frequency</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($heads as $head)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 text-muted text-xs font-mono">{{ $head->sort_order }}</td>
                                <td class="px-4 py-3 font-semibold text-ink">{{ $head->name }}</td>
                                <td class="px-4 py-3 text-muted capitalize">{{ $head->frequency->label() }}</td>
                                <td class="px-4 py-3">
                                    @if ($head->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Active</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.fees.heads.edit', $head) }}" class="text-link hover:underline text-xs">Edit</a>
                                        <form method="POST" action="{{ route('admin.fees.heads.destroy', $head) }}" onsubmit="return confirm('Delete this fee head?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
