<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\ReceiptPaper;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeeSettingsController extends Controller
{
    /** Changing any of these can redirect parents' money, so it needs the admin's current password. */
    public const CREDENTIAL_FIELDS = ['fees_esewa_mode', 'fees_esewa_merchant_code', 'fees_esewa_secret_key', 'fees_khalti_mode', 'fees_khalti_secret_key'];

    public function __construct(private FeeSettings $settings, private AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.fees.settings.edit', [
            'dueDay' => $this->settings->dueDay(),
            // Inputs take plain rupees ("100.00"): Money::parse() does not read the "रु" symbol back.
            'lateFine' => Money::decimal($this->settings->lateFine()),
            'receiptPaper' => $this->settings->receiptPaper()->value,
            'papers' => ReceiptPaper::options(),
            'onlineMinimum' => $this->settings->onlineMinimum() > 0 ? Money::decimal($this->settings->onlineMinimum()) : '',
            'libraryFinePerDay' => Money::decimal($this->settings->libraryFinePerDay()),
            'libraryFineMaximum' => Money::decimal($this->settings->libraryFineMaximum()),
            'graceDays' => $this->settings->graceDays(),
            'bankRequiresApproval' => $this->settings->bankRequiresApproval(),
            'chequeRequiresApproval' => $this->settings->chequeRequiresApproval(),
            'qrRequiresApproval' => $this->settings->qrRequiresApproval(),
            'esewaEnabled' => $this->settings->enabled('esewa'),
            'esewaMode' => $this->settings->mode('esewa'),
            'esewaMerchantCode' => $this->settings->get('fees_esewa_merchant_code'),
            'hasEsewaSecret' => $this->settings->hasSecret('fees_esewa_secret_key'),
            'khaltiEnabled' => $this->settings->enabled('khalti'),
            'khaltiMode' => $this->settings->mode('khalti'),
            'hasKhaltiSecret' => $this->settings->hasSecret('fees_khalti_secret_key'),
            'testModeGateways' => array_map(fn (string $gateway) => $gateway === 'esewa' ? 'eSewa' : 'Khalti', $this->settings->testModeGateways()),
            'testPaymentsAllowed' => FeeSettings::allowsTestPayments(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fees_due_day' => ['required', 'integer', 'between:1,28'],
            'fees_late_fine' => ['nullable', 'string', 'max:20'],
            'fees_fine_grace_days' => ['required', 'integer', 'min:0', 'max:90'],
            'fees_bank_requires_approval' => ['boolean'],
            'fees_cheque_requires_approval' => ['boolean'],
            'fees_qr_requires_approval' => ['boolean'],
            'fees_receipt_paper' => ['nullable', Rule::enum(ReceiptPaper::class)],
            'fees_online_minimum' => ['nullable', 'string', 'max:20'],
            'fees_library_fine_per_day' => ['nullable', 'string', 'max:20'],
            'fees_library_fine_maximum' => ['nullable', 'string', 'max:20'],
            'fees_esewa_enabled' => ['boolean'],
            'fees_esewa_mode' => ['required', 'in:sandbox,production'],
            'fees_esewa_merchant_code' => ['nullable', 'string', 'max:100'],
            'fees_esewa_secret_key' => ['nullable', 'string', 'max:255'],
            'fees_khalti_enabled' => ['boolean'],
            'fees_khalti_mode' => ['required', 'in:sandbox,production'],
            'fees_khalti_secret_key' => ['nullable', 'string', 'max:255'],
        ]);

        $gatewayChanges = $this->changedGatewayFields($data, $request);
        if (array_intersect($gatewayChanges, self::CREDENTIAL_FIELDS)) {
            $request->validate(['current_password' => ['required', 'current_password']], [
                'current_password.required' => __('Enter your current password to change a payment gateway\'s mode, merchant code or secret key.'),
                'current_password.current_password' => __('The password is incorrect.'),
            ]);
        }

        $lateFine = $this->rupees($data, 'fees_late_fine', __('Enter late fine in rupees, e.g. 50 or 100.'));
        // Fields this form version may not send (older forms, the API) keep their stored value.
        $optional = array_filter([
            'fees_receipt_paper' => $request->has('fees_receipt_paper') ? ($data['fees_receipt_paper'] ?? ReceiptPaper::A5->value) : null,
            'fees_online_minimum' => $request->has('fees_online_minimum') ? (string) $this->rupees($data, 'fees_online_minimum', __('Enter the minimum in rupees, e.g. 1000, or leave it empty.')) : null,
            'fees_library_fine_per_day' => $request->has('fees_library_fine_per_day') ? (string) $this->rupees($data, 'fees_library_fine_per_day', __('Enter the fine per day in rupees, e.g. 5.')) : null,
            // Empty or 0: the default maximum (FeeSettings::DEFAULT_LIBRARY_FINE_MAXIMUM).
            'fees_library_fine_maximum' => $request->has('fees_library_fine_maximum') ? (string) $this->rupees($data, 'fees_library_fine_maximum', __('Enter the largest library fine in rupees, e.g. 500, or leave it empty.')) : null,
        ], fn ($value) => $value !== null);

        $this->settings->save([
            ...$optional,
            'fees_due_day' => (string) $data['fees_due_day'],
            'fees_late_fine' => (string) $lateFine,
            'fees_fine_grace_days' => (string) $data['fees_fine_grace_days'],
            'fees_bank_requires_approval' => $request->boolean('fees_bank_requires_approval') ? '1' : '0',
            'fees_cheque_requires_approval' => $request->boolean('fees_cheque_requires_approval') ? '1' : '0',
            'fees_qr_requires_approval' => $request->boolean('fees_qr_requires_approval') ? '1' : '0',
            'fees_esewa_enabled' => $request->boolean('fees_esewa_enabled') ? '1' : '0',
            'fees_esewa_mode' => $data['fees_esewa_mode'],
            'fees_esewa_merchant_code' => $data['fees_esewa_merchant_code'] ?? null,
            'fees_esewa_secret_key' => filled($data['fees_esewa_secret_key'] ?? null) ? $data['fees_esewa_secret_key'] : null,
            'fees_khalti_enabled' => $request->boolean('fees_khalti_enabled') ? '1' : '0',
            'fees_khalti_mode' => $data['fees_khalti_mode'],
            'fees_khalti_secret_key' => filled($data['fees_khalti_secret_key'] ?? null) ? $data['fees_khalti_secret_key'] : null,
        ]);

        $this->audit->log('fee.settings.updated', current_school(), [
            ...$optional,
            'due_day' => $data['fees_due_day'],
            'bank_requires_approval' => $request->boolean('fees_bank_requires_approval'),
            'cheque_requires_approval' => $request->boolean('fees_cheque_requires_approval'),
            'qr_requires_approval' => $request->boolean('fees_qr_requires_approval'),
            'esewa_enabled' => $request->boolean('fees_esewa_enabled'),
            'khalti_enabled' => $request->boolean('fees_khalti_enabled'),
        ]);
        if ($gatewayChanges) {
            // Field names only: merchant codes and secrets never go into the audit log.
            $this->audit->log('fee.settings.gateway_changed', current_school(), ['fields' => $gatewayChanges]);
        }

        return redirect()->route('admin.fees.settings.edit')->with('success', 'Fee and payment gateway settings updated.');
    }

    /**
     * An optional rupee amount from the form, in paisa (0 when left empty).
     *
     * @param  array<string, mixed>  $data  validated input
     */
    private function rupees(array $data, string $field, string $message): int
    {
        if (! filled($data[$field] ?? null)) {
            return 0;
        }

        return Money::parse($data[$field]) ?? throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * Gateway settings this submission changes (a blank secret keeps the stored one).
     *
     * @param  array<string, mixed>  $data  validated input
     * @return list<string>
     */
    private function changedGatewayFields(array $data, Request $request): array
    {
        $changed = [];
        foreach (['esewa', 'khalti'] as $gateway) {
            if ($request->boolean("fees_{$gateway}_enabled") !== $this->settings->enabled($gateway)) {
                $changed[] = "fees_{$gateway}_enabled";
            }
            if ($data["fees_{$gateway}_mode"] !== $this->settings->mode($gateway)) {
                $changed[] = "fees_{$gateway}_mode";
            }
            if ($gateway === 'esewa' && (($data['fees_esewa_merchant_code'] ?? null) ?: null) !== ($this->settings->get('fees_esewa_merchant_code') ?: null)) {
                $changed[] = 'fees_esewa_merchant_code';
            }
            $secret = $data["fees_{$gateway}_secret_key"] ?? null;
            if (filled($secret) && $secret !== $this->settings->secret("fees_{$gateway}_secret_key")) {
                $changed[] = "fees_{$gateway}_secret_key";
            }
        }

        return $changed;
    }
}
