<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeeSettingsController extends Controller
{
    public function __construct(private FeeSettings $settings, private AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.fees.settings.edit', [
            'dueDay' => $this->settings->dueDay(),
            'lateFine' => Money::format($this->settings->lateFine()),
            'graceDays' => $this->settings->graceDays(),
            'bankRequiresApproval' => $this->settings->bankRequiresApproval(),
            'esewaEnabled' => $this->settings->enabled('esewa'),
            'esewaMode' => $this->settings->mode('esewa'),
            'esewaMerchantCode' => $this->settings->get('fees_esewa_merchant_code'),
            'hasEsewaSecret' => $this->settings->hasSecret('fees_esewa_secret_key'),
            'khaltiEnabled' => $this->settings->enabled('khalti'),
            'khaltiMode' => $this->settings->mode('khalti'),
            'hasKhaltiSecret' => $this->settings->hasSecret('fees_khalti_secret_key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fees_due_day' => ['required', 'integer', 'between:1,28'],
            'fees_late_fine' => ['nullable', 'string', 'max:20'],
            'fees_fine_grace_days' => ['required', 'integer', 'min:0', 'max:90'],
            'fees_bank_requires_approval' => ['boolean'],
            'fees_esewa_enabled' => ['boolean'],
            'fees_esewa_mode' => ['required', 'in:sandbox,production'],
            'fees_esewa_merchant_code' => ['nullable', 'string', 'max:100'],
            'fees_esewa_secret_key' => ['nullable', 'string', 'max:255'],
            'fees_khalti_enabled' => ['boolean'],
            'fees_khalti_mode' => ['required', 'in:sandbox,production'],
            'fees_khalti_secret_key' => ['nullable', 'string', 'max:255'],
        ]);

        $lateFine = 0;
        if (filled($data['fees_late_fine'] ?? null)) {
            $parsed = Money::parse($data['fees_late_fine']);
            if ($parsed === null) {
                throw ValidationException::withMessages(['fees_late_fine' => 'Enter late fine in rupees, e.g. 50 or 100.']);
            }
            $lateFine = $parsed;
        }

        $this->settings->save([
            'fees_due_day' => (string) $data['fees_due_day'],
            'fees_late_fine' => (string) $lateFine,
            'fees_fine_grace_days' => (string) $data['fees_fine_grace_days'],
            'fees_bank_requires_approval' => $request->boolean('fees_bank_requires_approval') ? '1' : '0',
            'fees_esewa_enabled' => $request->boolean('fees_esewa_enabled') ? '1' : '0',
            'fees_esewa_mode' => $data['fees_esewa_mode'],
            'fees_esewa_merchant_code' => $data['fees_esewa_merchant_code'] ?? null,
            'fees_esewa_secret_key' => filled($data['fees_esewa_secret_key'] ?? null) ? $data['fees_esewa_secret_key'] : null,
            'fees_khalti_enabled' => $request->boolean('fees_khalti_enabled') ? '1' : '0',
            'fees_khalti_mode' => $data['fees_khalti_mode'],
            'fees_khalti_secret_key' => filled($data['fees_khalti_secret_key'] ?? null) ? $data['fees_khalti_secret_key'] : null,
        ]);

        $this->audit->log('fee.settings.updated', current_school(), [
            'due_day' => $data['fees_due_day'],
            'esewa_enabled' => $request->boolean('fees_esewa_enabled'),
            'khalti_enabled' => $request->boolean('fees_khalti_enabled'),
        ]);

        return redirect()->route('admin.fees.settings.edit')->with('success', 'Fee and payment gateway settings updated.');
    }
}
