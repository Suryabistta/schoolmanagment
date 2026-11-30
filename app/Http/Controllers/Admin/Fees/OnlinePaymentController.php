<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Http\Controllers\Controller;
use App\Models\Fees\FeeOnlinePayment;
use App\Services\Fees\Money;
use App\Services\Fees\OnlinePaymentVerifier;
use App\Services\Fees\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * School admins' actions on the "Online payments to check" list of the receipts page (docs/08-FEES.md, G):
 * payments the gateway confirmed for a different amount ("review") and ones still unconfirmed after a day.
 * Accountants see the list but cannot act on it.
 */
class OnlinePaymentController extends Controller
{
    public function __construct(private OnlinePaymentVerifier $verifier, private PaymentService $payments) {}

    /** Ask the gateway again now. */
    public function recheck(FeeOnlinePayment $onlinePayment): RedirectResponse
    {
        try {
            $status = $this->verifier->recheck($onlinePayment);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('The gateway could not be reached. Try again in a few minutes.'));
        }

        return back()->with($status === 'completed' ? 'success' : 'info', match ($status) {
            'completed' => __('The gateway confirmed the payment: a receipt was issued.'),
            'failed' => __('The gateway says this payment did not go through. It is now marked failed.'),
            'review' => __('The gateway still confirms a different amount than expected. Settle it for the confirmed amount or mark it failed.'),
            default => __('The gateway has no final answer yet. It will be checked again automatically.'),
        });
    }

    /** Issue the receipt for the amount the gateway confirmed (a payment under review), after the admin checked it. */
    public function settle(Request $request, FeeOnlinePayment $onlinePayment): RedirectResponse
    {
        $data = $request->validateWithBag(self::errorBag($onlinePayment), [
            'confirmed_amount' => ['required', 'string', 'max:20'],
            'note' => ['required', 'string', 'min:5', 'max:200'],
        ], [
            'confirmed_amount.required' => __('Enter the amount the gateway confirmed.'),
            'note.required' => __('Say what you checked, e.g. the transaction in the merchant account.'),
        ]);
        $amount = Money::parse($data['confirmed_amount']);
        if (! $amount) {
            throw ValidationException::withMessages(['confirmed_amount' => __('Enter the amount in rupees, e.g. 4500 or 4500.50.')])->errorBag(self::errorBag($onlinePayment));
        }

        try {
            $this->verifier->settleConfirmed($onlinePayment, $amount, trim($data['note']), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('The gateway could not be reached. Try again in a few minutes.'));
        }

        $receipt = $onlinePayment->payment()->first();

        return redirect()->route('admin.fees.receipts.show', $receipt)
            ->with('success', __('Receipt :number issued for :amount.', ['number' => $receipt->receipt_no, 'amount' => Money::format($amount)]));
    }

    /** Close a payment under review or still unconfirmed as failed, with the admin's reason. */
    public function fail(Request $request, FeeOnlinePayment $onlinePayment): RedirectResponse
    {
        $data = $request->validateWithBag(self::errorBag($onlinePayment), ['note' => ['required', 'string', 'min:5', 'max:200']], [
            'note.required' => __('Say why this payment is marked failed.'),
        ]);

        try {
            $this->payments->markOnlineFailed($onlinePayment, trim($data['note']));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Online payment :reference marked failed.', ['reference' => $onlinePayment->transaction_uuid]));
    }

    /** Each row of the list has its own forms, so its validation errors go to its own bag. */
    public static function errorBag(FeeOnlinePayment $onlinePayment): string
    {
        return 'online'.$onlinePayment->id;
    }
}
