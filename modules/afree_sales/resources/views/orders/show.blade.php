@extends('layouts.app')

@section('title', $order->number.' | Afree-ERP')
@section('breadcrumb', __('sales::ui.orders.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
    <script defer src="{{ asset('js/sales-line-price.js') }}"></script>
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-order-show-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.orders.show.title') }}</p>
                <h1 id="sales-order-show-title">{{ $order->number }}</h1>
                <p class="sales-subtitle">
                    <span class="sales-status sales-status-{{ $order->status }}">{{ __('sales::ui.order_status.'.$order->status) }}</span>
                    <strong>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $order->total, '0', 2), $order->currency) }}</strong>
                </p>
                <div class="sales-actions">
                    @if ($abilities['orders_update'] && $order->statusEnum()->isEditable())
                        <a class="button button-primary" href="{{ route('sales.orders.edit', ['order' => $order->id]) }}">{{ __('sales::ui.orders.show.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('sales.orders.index') }}">{{ __('sales::ui.orders.show.back') }}</a>
                </div>
            </header>

            @include('sales::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('sales'))
                <p class="notice notice-error" role="alert">{{ $errors->first('sales') }}</p>
            @endif
            @if (! $order->statusEnum()->isEditable())
                <p class="notice">{{ __('sales::ui.orders.show.read_only') }}</p>
            @endif

            <section class="sales-panel" aria-labelledby="sales-order-information-title">
                <h2 id="sales-order-information-title">{{ __('sales::ui.orders.show.information') }}</h2>
                <dl class="sales-details">
                    <div><dt>{{ __('sales::ui.orders.show.customer') }}</dt><dd>{{ $order->customer_name }}</dd></div>
                    @if ($order->quote_id)
                        <div>
                            <dt>{{ __('sales::ui.orders.show.quote') }}</dt>
                            <dd><a class="sales-link" href="{{ route('sales.quotes.show', ['quote' => $order->quote_id]) }}">{{ __('sales::ui.quotes.show.title') }}</a></dd>
                        </div>
                    @endif
                    <div><dt>{{ __('sales::ui.orders.show.expected_delivery_date') }}</dt><dd>{{ $order->expected_delivery_date?->format('d/m/Y') ?? __('sales::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('sales::ui.orders.show.created_at') }}</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('sales::ui.orders.show.subtotal') }}</dt><dd>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $order->subtotal, '0', 2), $order->currency) }}</dd></div>
                    <div><dt>{{ __('sales::ui.orders.show.tax_total') }}</dt><dd>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $order->tax_total, '0', 2), $order->currency) }}</dd></div>
                    <div><dt>{{ __('sales::ui.orders.show.total') }}</dt><dd><strong>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $order->total, '0', 2), $order->currency) }}</strong></dd></div>
                    <div><dt>{{ __('sales::ui.orders.show.stock_status') }}</dt><dd><span class="sales-status sales-status-stock-{{ $order->stock_status }}">{{ __('sales::ui.stock_status.'.$order->stock_status) }}</span></dd></div>
                    @if ($order->validated_at)
                        <div><dt>{{ __('sales::ui.orders.show.validated_at') }}</dt><dd>{{ $order->validated_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($order->delivered_at)
                        <div><dt>{{ __('sales::ui.orders.show.delivered_at') }}</dt><dd>{{ $order->delivered_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($order->cancelled_at)
                        <div><dt>{{ __('sales::ui.orders.show.cancelled_at') }}</dt><dd>{{ $order->cancelled_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    <div><dt>{{ __('sales::ui.orders.show.notes') }}</dt><dd class="sales-prewrap">{{ $order->notes ?? __('sales::ui.common.not_provided') }}</dd></div>
                    @if ($order->cancel_reason)
                        <div><dt>{{ __('sales::ui.orders.show.cancel_reason') }}</dt><dd>{{ $order->cancel_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($order->status === 'draft' && $abilities['orders_confirm'])
                <section class="sales-panel" aria-labelledby="sales-order-validate-title">
                    <h2 id="sales-order-validate-title">{{ __('sales::ui.orders.show.validate_title') }}</h2>
                    <p class="field-hint">{{ __('sales::ui.orders.show.validate_hint') }}</p>
                    <form class="sales-stack-form" method="post" action="{{ route('sales.orders.validate', ['order' => $order->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('sales::ui.orders.show.validate_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            <section class="sales-panel" aria-labelledby="sales-order-lines-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-order-lines-title">{{ __('sales::ui.order_lines.section') }}</h2>
                    <span class="sales-count">{{ trans_choice('sales::ui.order_lines.count', $lines->count(), ['count' => $lines->count()]) }}</span>
                </header>

                @if ($lines->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.order_lines.empty') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.order_lines.sku') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.name') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.quantity') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.delivered_quantity') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.remaining_quantity') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.unit_price') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.line_total') }}</th>
                                    <th scope="col">{{ __('sales::ui.order_lines.reservation') }}</th>
                                    @if ($order->status === 'draft' && $abilities['orders_update'])
                                        <th scope="col">{{ __('sales::ui.common.actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $line)
                                    <tr>
                                        <td>{{ $line->sku }}</td>
                                        <td>{{ $line->name }}</td>
                                        <td>{{ $line->quantity }}</td>
                                        <td>{{ $line->delivered_quantity }}</td>
                                        <td>{{ $line->remainingQuantity() }}</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $line->unit_price, '0', 2), $order->currency) }}</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $line->total_incl_tax, '0', 2), $order->currency) }}</td>
                                        <td><span class="sales-status sales-status-reservation-{{ $line->reservation_status }}">{{ __('sales::ui.reservation_status.'.$line->reservation_status) }}</span></td>
                                        @if ($order->status === 'draft' && $abilities['orders_update'])
                                            <td>
                                                <form class="sales-inline-form" method="post" action="{{ route('sales.orders.lines.update', ['order' => $order->id, 'line' => $line->id]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="sales-sr-only" for="order-line-qty-{{ $line->id }}">{{ __('sales::ui.order_lines.quantity') }}</label>
                                                    <input id="order-line-qty-{{ $line->id }}" name="quantity" type="number" min="0.001" step="0.001" required value="{{ $line->quantity }}" aria-label="{{ __('sales::ui.order_lines.quantity') }}">
                                                    <label class="sales-sr-only" for="order-line-price-{{ $line->id }}">{{ __('sales::ui.order_lines.unit_price') }}</label>
                                                    <input id="order-line-price-{{ $line->id }}" name="unit_price" type="text" inputmode="decimal" value="{{ bcadd((string) $line->unit_price, '0', 2) }}" aria-label="{{ __('sales::ui.order_lines.unit_price') }}">
                                                    <label class="sales-sr-only" for="order-line-warehouse-{{ $line->id }}">{{ __('sales::ui.order_lines.warehouse_id') }}</label>
                                                    <select id="order-line-warehouse-{{ $line->id }}" name="warehouse_id" aria-label="{{ __('sales::ui.order_lines.warehouse_id') }}">
                                                        <option value="">—</option>
                                                        @foreach ($warehouses as $warehouse)
                                                            <option value="{{ $warehouse->id }}" @selected((string) $line->warehouse_id === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button class="button" type="submit">{{ __('sales::ui.order_lines.update_submit') }}</button>
                                                </form>
                                                <form class="sales-inline-form" method="post" action="{{ route('sales.orders.lines.destroy', ['order' => $order->id, 'line' => $line->id]) }}" onsubmit="return confirm('{{ __('sales::ui.order_lines.remove_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button sales-danger-button" type="submit">{{ __('sales::ui.order_lines.remove') }}</button>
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
                    <form class="sales-inline-add" method="post" action="{{ route('sales.orders.lines.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="sales-form-grid">
                            <div class="form-field">
                                <label for="order-line-product">{{ __('sales::ui.order_lines.product_id') }}</label>
                                <select id="order-line-product" name="product_id" required aria-describedby="order-line-product-hint">
                                    <option value="">{{ __('sales::ui.order_lines.product_choose') }}</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-price="{{ bcadd((string) $product->salePrice, '0', 2) }}" @selected((string) old('product_id') === $product->id)>{{ $product->sku }} — {{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <p id="order-line-product-hint" class="field-hint">{{ __('sales::ui.order_lines.product_hint') }}</p>
                                @error('product_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="order-line-quantity">{{ __('sales::ui.order_lines.quantity') }}</label>
                                <input id="order-line-quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}">
                                @error('quantity')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="order-line-price">{{ __('sales::ui.order_lines.unit_price') }}</label>
                                <input id="order-line-price" name="unit_price" type="text" inputmode="decimal" value="{{ old('unit_price') }}">
                                @error('unit_price')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="order-line-warehouse">{{ __('sales::ui.order_lines.warehouse_id') }}</label>
                                <select id="order-line-warehouse" name="warehouse_id" aria-describedby="order-line-warehouse-hint">
                                    <option value="">{{ __('sales::ui.quotes.show.warehouse_choose') }}</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                                <p id="order-line-warehouse-hint" class="field-hint">{{ __('sales::ui.order_lines.warehouse_hint') }}</p>
                                @error('warehouse_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('sales::ui.order_lines.add_submit') }}</button>
                        </div>
                    </form>
                @endif
            </section>

            @if ($abilities['deliveries_read'])
                <section class="sales-panel" aria-labelledby="sales-order-deliveries-title">
                    <header class="sales-panel-heading">
                        <h2 id="sales-order-deliveries-title">{{ __('sales::ui.deliveries.section') }}</h2>
                        <span class="sales-count">{{ trans_choice('sales::ui.deliveries.count', $deliveries->count(), ['count' => $deliveries->count()]) }}</span>
                    </header>

                    @if ($deliveries->isEmpty())
                        <div class="sales-empty">
                            <strong>{{ __('sales::ui.deliveries.empty') }}</strong>
                        </div>
                    @else
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('sales::ui.deliveries.number') }}</th>
                                        <th scope="col">{{ __('sales::ui.deliveries.delivered_at') }}</th>
                                        <th scope="col">{{ __('sales::ui.deliveries.note') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($deliveries as $delivery)
                                        <tr>
                                            <td><a class="sales-link" href="{{ route('sales.deliveries.show', ['delivery' => $delivery->id]) }}">{{ $delivery->number }}</a></td>
                                            <td>{{ $delivery->delivered_at->format('d/m/Y H:i') }}</td>
                                            <td>{{ $delivery->note ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif

            @if ($order->statusEnum()->canDeliver() && $abilities['deliveries_create'])
                <section class="sales-panel" aria-labelledby="sales-order-delivery-title">
                    <h2 id="sales-order-delivery-title">{{ __('sales::ui.orders.show.delivery_title') }}</h2>
                    @if ($deliverableLines->isEmpty())
                        <p class="field-hint">{{ __('sales::ui.orders.show.all_delivered') }}</p>
                    @else
                        <p class="field-hint">{{ __('sales::ui.orders.show.delivery_hint') }}</p>
                        <form class="sales-stack-form" method="post" action="{{ route('sales.orders.deliveries.store', ['order' => $order->id]) }}">
                            @csrf
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th scope="col">{{ __('sales::ui.order_lines.name') }}</th>
                                            <th scope="col">{{ __('sales::ui.order_lines.remaining_quantity') }}</th>
                                            <th scope="col">{{ __('sales::ui.deliveries.show.quantity') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($deliverableLines as $line)
                                            <tr>
                                                <td>{{ $line->sku }} — {{ $line->name }}</td>
                                                <td>{{ $line->remainingQuantity() }}</td>
                                                <td>
                                                    <input type="hidden" name="lines[{{ $loop->index }}][order_line_id]" value="{{ $line->id }}">
                                                    <label class="sales-sr-only" for="delivery-qty-{{ $line->id }}">{{ __('sales::ui.deliveries.show.quantity') }}</label>
                                                    <input id="delivery-qty-{{ $line->id }}" name="lines[{{ $loop->index }}][quantity]" type="number" min="0.001" step="0.001" max="{{ $line->remainingQuantity() }}" required value="{{ old('lines.'.$loop->index.'.quantity', $line->remainingQuantity()) }}">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="sales-form-grid">
                                <div class="form-field">
                                    <label for="delivery-delivered-at">{{ __('sales::ui.orders.show.delivered_at') }}</label>
                                    <input id="delivery-delivered-at" name="delivered_at" type="datetime-local" value="{{ old('delivered_at') }}">
                                    @error('delivered_at')
                                        <p class="field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="form-field">
                                    <label for="delivery-note">{{ __('sales::ui.orders.show.delivery_note') }}</label>
                                    <textarea id="delivery-note" name="note" rows="2" maxlength="5000">{{ old('note') }}</textarea>
                                    @error('note')
                                        <p class="field-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('sales::ui.orders.show.delivery_submit') }}</button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif

            @if ($order->statusEnum()->canCancel() && $abilities['orders_cancel'])
                <section class="sales-panel" aria-labelledby="sales-order-cancel-title">
                    <h2 id="sales-order-cancel-title">{{ __('sales::ui.orders.show.cancel_title') }}</h2>
                    <p class="field-hint">{{ __('sales::ui.orders.show.cancel_hint') }}</p>
                    <form class="sales-stack-form" method="post" action="{{ route('sales.orders.cancel', ['order' => $order->id]) }}" onsubmit="return confirm('{{ __('sales::ui.orders.show.cancel_confirm') }}')">
                        @csrf
                        <div class="form-field">
                            <label for="order-cancel-reason">{{ __('sales::ui.orders.show.cancel_reason') }}</label>
                            <textarea id="order-cancel-reason" name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button sales-danger-button" type="submit">{{ __('sales::ui.orders.show.cancel_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('sales.orders.index') }}">← {{ __('sales::ui.orders.show.back') }}</a></p>
    </div>
@endsection
