{{-- Voucher fields shared by the record and edit forms (a two-column grid). Expects $categories and $expense (a new or existing Expense). --}}
@php($mode = old('payment_mode', $expense->payment_mode ?? 'cash'))
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label for="voucher_no" class="form-label required">{{ __('Voucher Number') }}</label>
        <input type="text" name="voucher_no" id="voucher_no" value="{{ old('voucher_no', $expense->voucher_no) }}" class="form-input font-medium tabular-nums" required @error('voucher_no') aria-invalid="true" @enderror>
        @error('voucher_no')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <x-admin.date-field name="date" id="date" :label="__('Expense date')" :value="$expense->date ?? today()" required />

    <div>
        <label for="expense_category_id" class="form-label required">{{ __('Expense Category') }}</label>
        <select name="expense_category_id" id="expense_category_id" class="form-select w-full" required @error('expense_category_id') aria-invalid="true" @enderror>
            <option value="">{{ __('-- Choose Category --') }}</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @error('expense_category_id')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="amount" class="form-label required">{{ __('Amount (NPR)') }}</label>
        <input type="number" step="0.01" min="1" name="amount" id="amount" value="{{ old('amount', $expense->amount) }}" placeholder="{{ __('e.g. 2500.00') }}" class="form-input text-base font-semibold tabular-nums" required @error('amount') aria-invalid="true" @enderror>
        @error('amount')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="paid_to" class="form-label required">{{ __('Paid To (Payee / Vendor)') }}</label>
        <input type="text" name="paid_to" id="paid_to" value="{{ old('paid_to', $expense->paid_to) }}" placeholder="{{ __('e.g. Nepal Electricity Authority / Stationery Mart') }}" class="form-input" required @error('paid_to') aria-invalid="true" @enderror>
        @error('paid_to')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="payment_mode" class="form-label required">{{ __('Payment Mode') }}</label>
        <select name="payment_mode" id="payment_mode" class="form-select w-full" required @error('payment_mode') aria-invalid="true" @enderror>
            <option value="cash" @selected($mode === 'cash')>{{ __('Cash') }}</option>
            <option value="bank_transfer" @selected($mode === 'bank_transfer')>{{ __('Bank Transfer') }}</option>
            <option value="cheque" @selected($mode === 'cheque')>{{ __('Cheque') }}</option>
            <option value="esewa" @selected($mode === 'esewa')>eSewa</option>
            <option value="khalti" @selected($mode === 'khalti')>Khalti</option>
        </select>
        @error('payment_mode')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="form-label">{{ __('Description / Remarks') }}</label>
        <textarea name="notes" id="notes" rows="3" maxlength="500" class="form-input" placeholder="{{ __('Bill number, purpose, or authorization details...') }}" @error('notes') aria-invalid="true" @enderror>{{ old('notes', $expense->notes) }}</textarea>
        @error('notes')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
