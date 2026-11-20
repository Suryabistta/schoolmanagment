@extends('layouts.admin')

@section('title', 'Record School Expense')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Expenses', 'url' => route('admin.expenses.index')],
        ['label' => 'Record Expense']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Record School Expense" description="Log daily operational expenditure voucher with payment method and payee.">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">Back to Expenses</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please fix the following errors:</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="card p-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="voucher_no" class="form-label required">Voucher Number</label>
                    <input type="text" name="voucher_no" id="voucher_no" value="{{ old('voucher_no', $nextVoucher) }}" class="form-input w-full font-mono font-bold" required>
                </div>
                <div>
                    <label for="date" class="form-label required">Expense Date (AD)</label>
                    <input type="date" name="date" id="date" value="{{ old('date', today()->toDateString()) }}" class="form-input w-full" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="expense_category_id" class="form-label required">Expense Category</label>
                    <select name="expense_category_id" id="expense_category_id" class="form-select w-full" required>
                        <option value="">-- Choose Category --</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" {{ old('expense_category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="amount" class="form-label required">Amount (NPR)</label>
                    <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount') }}" placeholder="e.g. 2500.00" class="form-input w-full font-mono font-bold text-lg" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="paid_to" class="form-label required">Paid To (Payee / Vendor)</label>
                    <input type="text" name="paid_to" id="paid_to" value="{{ old('paid_to') }}" placeholder="e.g. Nepal Electricity Authority / Stationery Mart" class="form-input w-full" required>
                </div>
                <div>
                    <label for="payment_mode" class="form-label required">Payment Mode</label>
                    <select name="payment_mode" id="payment_mode" class="form-select w-full" required>
                        <option value="cash" {{ old('payment_mode') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank_transfer" {{ old('payment_mode') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer / Cheque</option>
                        <option value="esewa" {{ old('payment_mode') === 'esewa' ? 'selected' : '' }}>eSewa</option>
                        <option value="khalti" {{ old('payment_mode') === 'khalti' ? 'selected' : '' }}>Khalti</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="notes" class="form-label">Description / Remarks</label>
                <textarea name="notes" id="notes" rows="2" class="form-input w-full" placeholder="Bill number, purpose, or authorization details...">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Expense Voucher</button>
            </div>
        </form>
    </div>
@endsection
