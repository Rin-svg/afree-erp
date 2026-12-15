@extends('layouts.app')

@section('title', $order->number.' | Afree-ERP')
@section('breadcrumb', __('purchase::ui.orders.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/purchase.css') }}">
@endsection

@section('content')
    <div class="purchase-page">
        <section class="page-section" aria-labelledby="purchase-order-show-title">
            <header class="page-heading">
                <p class="purchase-eyebrow">{{ __('purchase::ui.orders.show.title') }}</p>
                <h1 id="purchase-order-show-title">{{ $order->number }}</h1>
                <p class="purchase-subtitle">
                    <span class="purchase-status purchase-status-{{ $order->status }}">{{ __('purchase::ui.status.'.$order->status) }}</span>
                    <strong>{{ \Afree\Purchase\Http\Web\MoneyFormat::display($order->money()->amount(), $order->currency) }}</strong>
                </p>
                <div class="purchase-actions">
                    @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                        <a class="button button-primary" href="{{ route('purchase.orders.edit', ['order' => $order->id]) }}">{{ __('purchase::ui.orders.show.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('purchase.index') }}">{{ __('purchase::ui.orders.show.back') }}</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('purchase'))
                <p class="notice notice-error" role="alert">{{ $errors->first('purchase') }}</p>
            @endif
            @if (! $order->statusEnum()->isEditable() && ! $order->statusEnum()->isClosed())
                <p class="notice">{{ __('purchase::ui.orders.show.read_only') }}</p>
            @endif

            <section class="purchase-panel" aria-labelledby="purchase-order-information-title">
                <h2 id="purchase-order-information-title">{{ __('purchase::ui.orders.show.information') }}</h2>
                <dl class="purchase-details">
                    <div><dt>{{ __('purchase::ui.orders.show.supplier') }}</dt><dd>@include('purchase::purchase._supplier', ['supplierId' => $order->supplier_id])</dd></div>
                    <div><dt>{{ __('purchase::ui.orders.show.expected_date') }}</dt><dd>{{ $order->expected_date?->format('d/m/Y') ?? __('purchase::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('purchase::ui.orders.show.created_at') }}</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('purchase::ui.orders.show.notes') }}</dt><dd class="purchase-prewrap">{{ $order->notes ?? __('purchase::ui.common.not_provided') }}</dd></div>
                    @if ($order->rejection_reason)
                        <div><dt>{{ __('purchase::ui.orders.show.rejection_reason') }}</dt><dd>{{ $order->rejection_reason }}</dd></div>
                    @endif
                    @if ($order->cancel_reason)
                        <div><dt>{{ __('purchase::ui.orders.show.cancel_reason') }}</dt><dd>{{ $order->cancel_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($order->status === 'draft' && $abilities['orders_submit'])
                <section class="purchase-panel" aria-labelledby="purchase-order-submit-title">
                    <h2 id="purchase-order-submit-title">{{ __('purchase::ui.orders.show.submit_title') }}</h2>
                    <p class="field-hint">{{ __('purchase::ui.orders.show.submit_hint') }}</p>
                    <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.submit', ['order' => $order->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('purchase::ui.orders.show.submit_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->status === 'submitted' && $abilities['orders_approve'])
                <div class="purchase-split">
                    <section class="purchase-panel" aria-labelledby="purchase-order-approve-title">
                        <h2 id="purchase-order-approve-title">{{ __('purchase::ui.orders.show.decision_title') }}</h2>
                        <p class="field-hint">{{ __('purchase::ui.orders.show.approve_hint') }}</p>
                        <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.approve', ['order' => $order->id]) }}">
                            @csrf
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('purchase::ui.orders.show.approve_submit') }}</button>
                            </div>
                        </form>
                    </section>

                    <section class="purchase-panel" aria-labelledby="purchase-order-reject-title">
                        <h2 id="purchase-order-reject-title">{{ __('purchase::ui.orders.show.reject_title') }}</h2>
                        <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.reject', ['order' => $order->id]) }}" onsubmit="return confirm('{{ __('purchase::ui.orders.show.reject_confirm') }}')">
                            @csrf
                            <div class="form-field">
                                <label for="reject-reason">{{ __('purchase::ui.orders.show.reason') }}</label>
                                <textarea id="reject-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-actions">
                                <button class="button purchase-danger-button" type="submit">{{ __('purchase::ui.orders.show.reject_submit') }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            <section class="purchase-panel" aria-labelledby="purchase-order-lines-title">
                <header class="purchase-panel-heading">
                    <h2 id="purchase-order-lines-title">{{ __('purchase::ui.lines.section') }}</h2>
                    <span class="purchase-count">{{ trans_choice('purchase::ui.lines.count', $lines->count(), ['count' => $lines->count()]) }}</span>
                </header>

                @if ($lines->isEmpty())
                    <div class="purchase-empty">
                        <strong>{{ __('purchase::ui.lines.empty') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('purchase::ui.lines.sku') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.name') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.quantity') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.received_quantity') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.remaining_quantity') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.unit_price') }}</th>
                                    <th scope="col">{{ __('purchase::ui.lines.line_total') }}</th>
                                    @if ($order->status === 'draft' && $abilities['orders_update'])
                                        <th scope="col">{{ __('purchase::ui.common.actions') }}</th>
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
                                        <td>{{ \Afree\Purchase\Http\Web\MoneyFormat::display(bcadd((string) $line->unit_price, '0', 2), $order->currency) }}</td>
                                        <td>{{ \Afree\Purchase\Http\Web\MoneyFormat::display(bcadd((string) $line->line_total, '0', 2), $order->currency) }}</td>
                                        @if ($order->status === 'draft' && $abilities['orders_update'])
                                            <td>
                                                <form class="purchase-inline-form" method="post" action="{{ route('purchase.orders.lines.update', ['order' => $order->id, 'line' => $line->id]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="purchase-sr-only" for="line-qty-{{ $line->id }}">{{ __('purchase::ui.lines.quantity') }}</label>
                                                    <input id="line-qty-{{ $line->id }}" name="quantity" type="number" min="0.001" step="0.001" required value="{{ $line->quantity }}" aria-label="{{ __('purchase::ui.lines.quantity') }}">
                                                    <label class="purchase-sr-only" for="line-price-{{ $line->id }}">{{ __('purchase::ui.lines.unit_price') }}</label>
                                                    <input id="line-price-{{ $line->id }}" name="unit_price" type="text" inputmode="decimal" required value="{{ bcadd((string) $line->unit_price, '0', 2) }}" aria-label="{{ __('purchase::ui.lines.unit_price') }}">
                                                    <button class="button" type="submit">{{ __('purchase::ui.lines.update_submit') }}</button>
                                                </form>
                                                <form class="purchase-inline-form" method="post" action="{{ route('purchase.orders.lines.destroy', ['order' => $order->id, 'line' => $line->id]) }}" onsubmit="return confirm('{{ __('purchase::ui.lines.remove_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button purchase-danger-button" type="submit">{{ __('purchase::ui.lines.remove') }}</button>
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
                    <form class="purchase-inline-add" method="post" action="{{ route('purchase.orders.lines.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="purchase-form-grid">
                            <div class="form-field">
                                <label for="line-product">{{ __('purchase::ui.lines.product_id') }}</label>
                                <input id="line-product" name="product_id" type="text" pattern="[0-9a-fA-F-]{36}" required value="{{ old('product_id') }}" aria-describedby="line-product-hint">
                                <p id="line-product-hint" class="field-hint">{{ __('purchase::ui.lines.product_hint') }}</p>
                                @error('product_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="line-quantity">{{ __('purchase::ui.lines.quantity') }}</label>
                                <input id="line-quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}">
                                @error('quantity')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="line-unit-price">{{ __('purchase::ui.lines.unit_price') }}</label>
                                <input id="line-unit-price" name="unit_price" type="text" inputmode="decimal" value="{{ old('unit_price') }}">
                                @error('unit_price')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('purchase::ui.lines.add_submit') }}</button>
                        </div>
                    </form>
                @endif
            </section>

            @if ($abilities['receipts_read'])
                <section class="purchase-panel" aria-labelledby="purchase-order-receipts-title">
                    <header class="purchase-panel-heading">
                        <h2 id="purchase-order-receipts-title">{{ __('purchase::ui.receipts.section') }}</h2>
                        <span class="purchase-count">{{ trans_choice('purchase::ui.receipts.count', $receipts->count(), ['count' => $receipts->count()]) }}</span>
                    </header>

                    @if ($receipts->isEmpty())
                        <div class="purchase-empty">
                            <strong>{{ __('purchase::ui.receipts.empty') }}</strong>
                        </div>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('purchase::ui.receipts.number') }}</th>
                                        <th scope="col">{{ __('purchase::ui.receipts.received_at') }}</th>
                                        <th scope="col">{{ __('purchase::ui.receipts.note') }}</th>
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
                <section class="purchase-panel" aria-labelledby="purchase-order-receive-title">
                    <h2 id="purchase-order-receive-title">{{ __('purchase::ui.receipts.receive_title') }}</h2>
                    <p class="field-hint">{{ __('purchase::ui.receipts.receive_hint') }}</p>
                    <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.receipts.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('purchase::ui.lines.name') }}</th>
                                        <th scope="col">{{ __('purchase::ui.lines.remaining_quantity') }}</th>
                                        <th scope="col">{{ __('purchase::ui.lines.received_quantity') }}</th>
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
                                                    <label class="purchase-sr-only" for="receive-qty-{{ $line->id }}">{{ __('purchase::ui.lines.quantity') }}</label>
                                                    <input id="receive-qty-{{ $line->id }}" name="lines[{{ $loop->index }}][quantity]" type="number" min="0.001" step="0.001" max="{{ $line->remainingQuantity() }}" value="{{ old('lines.'.$loop->index.'.quantity', $line->remainingQuantity()) }}">
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-field">
                            <label for="receive-note">{{ __('purchase::ui.receipts.note') }}</label>
                            <textarea id="receive-note" name="note" rows="2" maxlength="5000">{{ old('note') }}</textarea>
                            @error('note')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('purchase::ui.receipts.receive_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->status === 'received' && $abilities['orders_cancel'])
                <section class="purchase-panel" aria-labelledby="purchase-order-close-title">
                    <h2 id="purchase-order-close-title">{{ __('purchase::ui.orders.show.close_title') }}</h2>
                    <p class="field-hint">{{ __('purchase::ui.orders.show.close_hint') }}</p>
                    <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.close', ['order' => $order->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('purchase::ui.orders.show.close_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($order->statusEnum()->canCancel() && ! $hasReceived && $abilities['orders_cancel'])
                <section class="purchase-panel" aria-labelledby="purchase-order-cancel-title">
                    <h2 id="purchase-order-cancel-title">{{ __('purchase::ui.orders.show.cancel_title') }}</h2>
                    <p class="field-hint">{{ __('purchase::ui.orders.show.cancel_hint') }}</p>
                    <form class="purchase-stack-form" method="post" action="{{ route('purchase.orders.cancel', ['order' => $order->id]) }}" onsubmit="return confirm('{{ __('purchase::ui.orders.show.cancel_confirm') }}')">
                        @csrf
                        <div class="form-field">
                            <label for="cancel-reason">{{ __('purchase::ui.orders.show.reason') }}</label>
                            <textarea id="cancel-reason" name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button purchase-danger-button" type="submit">{{ __('purchase::ui.orders.show.cancel_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('purchase.index') }}">← {{ __('purchase::ui.common.back_to_list') }}</a></p>
    </div>
@endsection
