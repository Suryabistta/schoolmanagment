@extends('layouts.admin')

@section('title', 'Expense Categories')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Expenses', 'url' => route('admin.expenses.index')],
        ['label' => 'Categories']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Expense Categories" description="Define expenditure accounts (Office Supplies, Electricity, Internet, Maintenance, Fuel).">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">Back to Expenses</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Add Expense Category</h3>

            <form method="POST" action="{{ route('admin.expenses.categories.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label required">Category Name</label>
                    <input type="text" name="name" id="name" placeholder="e.g. Utility Bills, Fuel/Diesel" class="form-input w-full" required>
                </div>

                <div>
                    <label for="code" class="form-label">Account Code (Optional)</label>
                    <input type="text" name="code" id="code" placeholder="e.g. EXP-101" class="form-input w-full font-mono">
                </div>

                <div>
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" rows="2" class="form-input w-full"></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-full">Save Category</button>
            </form>
        </div>

        <div class="md:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Configured Categories</h3>

            @if ($categories->isEmpty())
                <p class="text-xs text-muted">No expense categories created yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-2.5 px-3">Name</th>
                                <th class="py-2.5 px-3">Code</th>
                                <th class="py-2.5 px-3 text-center">Vouchers Count</th>
                                <th class="py-2.5 px-3 text-right">Total Spent</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium text-slate-800">{{ $cat->name }}</td>
                                    <td class="py-2.5 px-3 font-mono text-xs text-muted">{{ $cat->code ?? '—' }}</td>
                                    <td class="py-2.5 px-3 text-center text-xs font-mono">{{ $cat->expenses_count }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-800">
                                        Rs. {{ number_format($cat->expenses_sum_amount ?? 0, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
