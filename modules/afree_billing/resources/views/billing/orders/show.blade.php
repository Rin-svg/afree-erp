@extends('layouts.app')

@section('title', $order->number.' | Afree-ERP')
@section('breadcrumb', __('billing::ui.orders.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="billing-order-show-title">
            <header class="page-heading">
                <p class="billing-eyebrow">{{ __('billing::ui.orders.show.title') }}</p>
                <h1 id="billing-order-show-title">{{ $order->number }}</h1>
                <p class="billing-subtitle">
                    <span class="billing-status billing-status-{{ $order->status }}">{{ __('billing::ui.status.'.$order->status) }}</span>
                    <strong>{{ \Afree\Billing\Http\Web\MoneyFormat::display($order->money()->amount(), $order->currency) }}</strong>
                </p>
                <div class="billing-actions">
                    @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                        <a class="button button-primary" href="{{ route('billing.orders.edit', ['order' => $order->id]) }}">{{ __('billing::ui.orders.show.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('billing.index') }}">{{ __('billing::ui.orders.show.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('billing'))
                <p class="notice notice-error" role="alert">{{ $errors->first('billing') }}</p>
            @endif
            @if (! $order->statusEnum()->isEditable() && ! $order->statusEnum()->isClosed())
                <p class="notice">{{ __('billing::ui.orders.show.read_only') }}</p>
            @endif

            <section class="billing-panel" aria-labelledby="billing-order-information-title">
                <h2 id="billing-order-information-title">{{ __('billing::ui.orders.show.information') }}</h2>
                <dl class="billing-details">
                    <div><dt>{{ __('billing::ui.orders.show.supplier') }}</dt><dd>@include('billing::billing._supplier', ['supplierId' => $order->supplier_id])</dd></div>
                    <div><dt>{{ __('billing::ui.orders.show.expected_date') }}</dt><dd>{{ $order->expected_date?->format('d/m/Y') ?? __('billing::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('billing::ui.orders.show.created_at') }}</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('billing::ui.orders.show.notes') }}</dt><dd class="billing-prewrap">{{ $order->notes ?? __('billing::ui.common.not_provided') }}</dd></div>
                    @if ($order->rejection_reason)
                        <div><dt>{{ __('billing::ui.orders.show.rejection_reason') }}</dt><dd>{{ $order->rejection_reason }}</dd></div>
                    @endif
                    @if ($order->cancel_reason)
                        <div><dt>{{ __('billing::ui.orders.show.cancel_reason') }}</dt><dd>{{ $order->cancel_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($order->status === 'draft' && $abilities['orders_submit'])
                <section class="billing-panel" aria-labelledby="billing-order-submit-title">
                    <h2 id="billing-order-submit-title">{{ __('billing::ui.orders.show.submit_title') }}</h2>
                    <p class="field-hint">{{ __('billing::ui.orders.show.submit_hint') }}</p>
                    <form class="billing-stack-form" method="post" action="{{ route('billing.orders.submit', ['order' => $order->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('billing::ui.orders.show.submit_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->status === 'submitted' && $abilities['orders_approve'])
                <div class="billing-split">
                    <section class="billing-panel" aria-labelledby="billing-order-approve-title">
                        <h2 id="billing-order-approve-title">{{ __('billing::ui.orders.show.decision_title') }}</h2>
                        <p class="field-hint">{{ __('billing::ui.orders.show.approve_hint') }}</p>
                        <form class="billing-stack-form" method="post" action="{{ route('billing.orders.approve', ['order' => $order->id]) }}">
                            @csrf
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('billing::ui.orders.show.approve_submit') }}</button>
                            </div>
                        </form>
                    </section>

                    <section class="billing-panel" aria-labelledby="billing-order-reject-title">
                        <h2 id="billing-order-reject-title">{{ __('billing::ui.orders.show.reject_title') }}</h2>
                        <form class="billing-stack-form" method="post" action="{{ route('billing.orders.reject', ['order' => $order->id]) }}" onsubmit="return confirm('{{ __('billing::ui.orders.show.reject_confirm') }}')">
                            @csrf
                            <div class="form-field">
                                <label for="reject-reason">{{ __('billing::ui.orders.show.reason') }}</label>
                                <textarea id="reject-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-actions">
                                <button class="button billing-danger-button" type="submit">{{ __('billing::ui.orders.show.reject_submit') }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            <section class="billing-panel" aria-labelledby="billing-order-lines-title">
                <header class="billing-panel-heading">
                    <h2 id="billing-order-lines-title">{{ __('billing::ui.lines.section') }}</h2>
                    <span class="billing-count">{{ trans_choice('billing::ui.lines.count', $lines->count(), ['count' => $lines->count()]) }}</span>
                </header>

                @if ($lines->isEmpty())
                    <div class="billing-empty">
                        <strong>{{ __('billing::ui.lines.empty') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('billing::ui.lines.sku') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.name') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.quantity') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.received_quantity') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.remaining_quantity') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.unit_price') }}</th>
                                    <th scope="col">{{ __('billing::ui.lines.line_total') }}</th>
                                    @if ($order->status === 'draft' && $abilities['orders_update'])
                                        <th scope="col">{{ __('billing::ui.common.actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $line)
                                    <tr>
                                        <td>{{ $line->sku }}</td>
                                        <td>{{ $line->name }}</td>
                                        <td>{{ $line->quantity }}</td>
                                        <td>{{ $line->received_quantity }}</td>
                                        <td>{{ $line->remainingQuantity() }}</td>
                                        <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display(bcadd((string) $line->unit_price, '0', 2), $order->currency) }}</td>
                                        <td>{{ \Afree\Billing\Http\Web\MoneyFormat::display(bcadd((string) $line->line_total, '0', 2), $order->currency) }}</td>
                                        @if ($order->status === 'draft' && $abilities['orders_update'])
                                            <td>
                                                <form class="billing-inline-form" method="post" action="{{ route('billing.orders.lines.update', ['order' => $order->id, 'line' => $line->id]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="billing-sr-only" for="line-qty-{{ $line->id }}">{{ __('billing::ui.lines.quantity') }}</label>
                                                    <input id="line-qty-{{ $line->id }}" name="quantity" type="number" min="0.001" step="0.001" required value="{{ $line->quantity }}" aria-label="{{ __('billing::ui.lines.quantity') }}">
                                                    <label class="billing-sr-only" for="line-price-{{ $line->id }}">{{ __('billing::ui.lines.unit_price') }}</label>
                                                    <input id="line-price-{{ $line->id }}" name="unit_price" type="text" inputmode="decimal" required value="{{ bcadd((string) $line->unit_price, '0', 2) }}" aria-label="{{ __('billing::ui.lines.unit_price') }}">
                                                    <button class="button" type="submit">{{ __('billing::ui.lines.update_submit') }}</button>
                                                </form>
                                                <form class="billing-inline-form" method="post" action="{{ route('billing.orders.lines.destroy', ['order' => $order->id, 'line' => $line->id]) }}" onsubmit="return confirm('{{ __('billing::ui.lines.remove_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button billing-danger-button" type="submit">{{ __('billing::ui.lines.remove') }}</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($order->status === 'draft' && $abilities['orders_update'])
                    @if ($products === [])
                        <p class="notice">
                            {{ __('billing::ui.lines.no_products') }}
                            @if (\Illuminate\Support\Facades\Route::has('catalog.products.index'))
                                <a class="billing-link" href="{{ route('catalog.products.index') }}">{{ __('billing::ui.lines.products_link') }}</a>
                            @endif
                        </p>
                    @else
                    <form class="billing-inline-add" method="post" action="{{ route('billing.orders.lines.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="billing-form-grid">
                            <div class="form-field">
                                <label for="line-product">{{ __('billing::ui.lines.product_id') }}</label>
                                <select id="line-product" name="product_id" required aria-describedby="line-product-hint">
                                    <option value="">{{ __('billing::ui.lines.product_placeholder') }}</option>
                                    @foreach ($products as $productId => $productLabel)
                                        <option value="{{ $productId }}" @selected((string) old('product_id') === (string) $productId)>{{ $productLabel }}</option>
                                    @endforeach
                                </select>
                                <p id="line-product-hint" class="field-hint">{{ __('billing::ui.lines.product_hint') }}</p>
                                @error('product_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="line-quantity">{{ __('billing::ui.lines.quantity') }}</label>
                                <input id="line-quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}">
                                @error('quantity')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="line-unit-price">{{ __('billing::ui.lines.unit_price') }}</label>
                                <input id="line-unit-price" name="unit_price" type="text" inputmode="decimal" value="{{ old('unit_price') }}">
                                @error('unit_price')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('billing::ui.lines.add_submit') }}</button>
                        </div>
                    </form>
                    @endif
                @endif
            </section>

            @if ($abilities['receipts_read'])
                <section class="billing-panel" aria-labelledby="billing-order-receipts-title">
                    <header class="billing-panel-heading">
                        <h2 id="billing-order-receipts-title">{{ __('billing::ui.receipts.section') }}</h2>
                        <span class="billing-count">{{ trans_choice('billing::ui.receipts.count', $receipts->count(), ['count' => $receipts->count()]) }}</span>
                    </header>

                    @if ($receipts->isEmpty())
                        <div class="billing-empty">
                            <strong>{{ __('billing::ui.receipts.empty') }}</strong>
                        </div>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('billing::ui.receipts.number') }}</th>
                                        <th scope="col">{{ __('billing::ui.receipts.received_at') }}</th>
                                        <th scope="col">{{ __('billing::ui.receipts.note') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($receipts as $receipt)
                                        <tr>
                                            <td>{{ $receipt->number }}</td>
                                            <td>{{ $receipt->received_at->format('d/m/Y H:i') }}</td>
                                            <td>{{ $receipt->note ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif

            @if ($order->status === 'approved' && $abilities['receipts_create'])
                <section class="billing-panel" aria-labelledby="billing-order-receive-title">
                    <h2 id="billing-order-receive-title">{{ __('billing::ui.receipts.receive_title') }}</h2>
                    <p class="field-hint">{{ __('billing::ui.receipts.receive_hint') }}</p>
                    <form class="billing-stack-form" method="post" action="{{ route('billing.orders.receipts.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('billing::ui.lines.name') }}</th>
                                        <th scope="col">{{ __('billing::ui.lines.remaining_quantity') }}</th>
                                        <th scope="col">{{ __('billing::ui.lines.received_quantity') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($lines as $line)
                                        @if (! $line->isFullyReceived())
                                            <tr>
                                                <td>{{ $line->sku }} — {{ $line->name }}</td>
                                                <td>{{ $line->remainingQuantity() }}</td>
                                                <td>
                                                    <input type="hidden" name="lines[{{ $loop->index }}][order_line_id]" value="{{ $line->id }}">
                                                    <label class="billing-sr-only" for="receive-qty-{{ $line->id }}">{{ __('billing::ui.lines.quantity') }}</label>
                                                    <input id="receive-qty-{{ $line->id }}" name="lines[{{ $loop->index }}][quantity]" type="number" min="0.001" step="0.001" max="{{ $line->remainingQuantity() }}" value="{{ old('lines.'.$loop->index.'.quantity', $line->remainingQuantity()) }}">
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-field">
                            <label for="receive-note">{{ __('billing::ui.receipts.note') }}</label>
                            <textarea id="receive-note" name="note" rows="2" maxlength="5000">{{ old('note') }}</textarea>
                            @error('note')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('billing::ui.receipts.receive_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->status === 'received' && $abilities['orders_cancel'])
                <section class="billing-panel" aria-labelledby="billing-order-close-title">
                    <h2 id="billing-order-close-title">{{ __('billing::ui.orders.show.close_title') }}</h2>
                    <p class="field-hint">{{ __('billing::ui.orders.show.close_hint') }}</p>
                    <form class="billing-stack-form" method="post" action="{{ route('billing.orders.close', ['order' => $order->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('billing::ui.orders.show.close_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->statusEnum()->canCancel() && ! $hasReceived && $abilities['orders_cancel'])
                <section class="billing-panel" aria-labelledby="billing-order-cancel-title">
                    <h2 id="billing-order-cancel-title">{{ __('billing::ui.orders.show.cancel_title') }}</h2>
                    <p class="field-hint">{{ __('billing::ui.orders.show.cancel_hint') }}</p>
                    <form class="billing-stack-form" method="post" action="{{ route('billing.orders.cancel', ['order' => $order->id]) }}" onsubmit="return confirm('{{ __('billing::ui.orders.show.cancel_confirm') }}')">
                        @csrf
                        <div class="form-field">
                            <label for="cancel-reason">{{ __('billing::ui.orders.show.reason') }}</label>
                            <textarea id="cancel-reason" name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button billing-danger-button" type="submit">{{ __('billing::ui.orders.show.cancel_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('billing.index') }}">← {{ __('billing::ui.common.back_to_list') }}</a></p>
    </div>
@endsection
