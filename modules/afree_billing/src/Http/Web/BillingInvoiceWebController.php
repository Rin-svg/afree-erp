<?php

declare(strict_types=1);

namespace Afree\Billing\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Billing\Application\BillingAmounts;
use Afree\Billing\Application\CreateInvoice;
use Afree\Billing\Application\InvoiceRecords;
use Afree\Billing\Application\RecordInvoicePayment;
use Afree\Billing\Application\ValidateInvoice;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingNotFound;
use Afree\Billing\Http\BillingRules;
use Afree\Billing\Http\Web\Concerns\HandlesBillingWeb;
use Afree\Billing\Infrastructure\BillingInvoice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BillingInvoiceWebController
{
    use HandlesBillingWeb;

    public function index(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        $invoices = BillingInvoice::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        /** @var view-string $view */
        $view = 'billing::billing.invoices.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'invoices' => $invoices,
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        BillingAmounts $amounts,
    ): View {
        /** @var view-string $view */
        $view = 'billing::billing.invoices.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'defaultBasis' => $amounts->defaultInvoiceQuantityBasis(),
            'sourceType' => $request->query('source_type', 'customer'),
            'sourceOrderId' => $request->query('source_order_id', ''),
        ]);
    }

    public function store(Request $request, CreateInvoice $createInvoice): RedirectResponse
    {
        /** @var array{source_type: string, source_order_id: string, due_on: string, quantity_basis?: string, notes?: string|null} $input */
        $input = $request->validate(BillingRules::invoiceCreate());

        try {
            $invoice = $createInvoice($input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.invoices.show', ['invoice' => $invoice->id])
            ->with('status', __('billing::ui.messages.invoice_created'));
    }

    public function show(
        Request $request,
        string $invoice,
        InvoiceRecords $records,
        Navigation $navigation,
        Authorizer $authorizer,
    ): View {
        try {
            $found = $records->invoice($invoice);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        /** @var view-string $view */
        $view = 'billing::billing.invoices.show';

        $paid = Money::zero($found->currency);
        $payments = $records->payments($found);

        foreach ($payments as $payment) {
            $paid = $paid->plus($payment->money());
        }

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'invoice' => $found,
            'lines' => $records->lines($found),
            'payments' => $payments,
            'paidAmount' => $paid,
            'balance' => $found->money()->minus($paid),
        ]);
    }

    public function validateInvoice(Request $request, string $invoice, ValidateInvoice $validateInvoice): RedirectResponse
    {
        try {
            $validateInvoice($invoice);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.invoices.show', ['invoice' => $invoice])
            ->with('status', __('billing::ui.messages.invoice_validated'));
    }

    public function storePayment(Request $request, string $invoice, RecordInvoicePayment $recordPayment): RedirectResponse
    {
        /** @var array{amount: string, method: string, received_on?: string|null, reference?: string|null} $input */
        $input = $request->validate(BillingRules::invoicePayment());

        try {
            $recordPayment($invoice, $input);
        } catch (BillingConflict|BillingInvalid $e) {
            return $this->failure($e);
        } catch (BillingNotFound $e) {
            $this->notFound($e);
        }

        return redirect()
            ->route('billing.invoices.show', ['invoice' => $invoice])
            ->with('status', __('billing::ui.messages.payment_recorded'));
    }
}
