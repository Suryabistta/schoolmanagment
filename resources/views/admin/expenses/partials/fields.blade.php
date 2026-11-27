{{-- Voucher fields shared by the record and edit forms. Expects $categories and $expense (a new or existing Expense). --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="voucher_no" class="form-label required">Voucher Number</label>
        <input type="text" name="voucher_no" id="voucher_no" value="{{ old('voucher_no', $expense->voucher_no) }}" class="form-input w-full font-mono font-bold" required>
    </div>
    <div>
        <label for="date" class="form-label required">Expense Date (AD)</label>
        <input type="date" name="date" id="date" value="{{ old('date', $expense->date?->toDateString() ?? today()->toDateString()) }}" class="form-input w-full" required>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="expense_category_id" class="form-label required">Expense Category</label>
        <select name="expense_category_id" id="expense_category_id" class="form-select w-full" required>
            <option value="">-- Choose Category --</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="amount" class="form-label required">Amount (NPR)</label>
        <input type="number" step="0.01" min="1" name="amount" id="amount" value="{{ old('amount', $expense->amount) }}" placeholder="e.g. 2500.00" class="form-input w-full font-mono font-bold text-lg" required>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="paid_to" class="form-label required">Paid To (Payee / Vendor)</label>
        <input type="text" name="paid_to" id="paid_to" value="{{ old('paid_to', $expense->paid_to) }}" placeholder="e.g. Nepal Electricity Authority / Stationery Mart" class="form-input w-full" required>
    </div>
    <div>
        <label for="payment_mode" class="form-label required">Payment Mode</label>
        @php($mode = old('payment_mode', $expense->payment_mode ?? 'cash'))
        <select name="payment_mode" id="payment_mode" class="form-select w-full" required>
            <option value="cash" @selected($mode === 'cash')>Cash</option>
            <option value="bank_transfer" @selected($mode === 'bank_transfer')>{{ __('Bank Transfer') }}</option>
            <option value="cheque" @selected($mode === 'cheque')>{{ __('Cheque') }}</option>
            <option value="esewa" @selected($mode === 'esewa')>eSewa</option>
            <option value="khalti" @selected($mode === 'khalti')>Khalti</option>
        </select>
    </div>
</div>

<div>
    <label for="notes" class="form-label">Description / Remarks</label>
    <textarea name="notes" id="notes" rows="2" maxlength="500" class="form-input w-full" placeholder="Bill number, purpose, or authorization details...">{{ old('notes', $expense->notes) }}</textarea>
</div>
