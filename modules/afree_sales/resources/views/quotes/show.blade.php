@extends('layouts.app')

@section('title', $quote->number.' | Afree-ERP')
@section('breadcrumb', __('sales::ui.quotes.show.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
    <script defer src="{{ asset('js/sales-line-price.js') }}"></script>
@endsection

@section('content')
    <div class="sales-page">
        <section class="page-section" aria-labelledby="sales-quote-show-title">
            <header class="page-heading">
                <p class="sales-eyebrow">{{ __('sales::ui.quotes.show.title') }}</p>
                <h1 id="sales-quote-show-title">{{ $quote->number }}</h1>
                <p class="sales-subtitle">
                    <span class="sales-status sales-status-{{ $quote->status }}">{{ __('sales::ui.quote_status.'.$quote->status) }}</span>
                    <strong>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->total, '0', 2), $quote->currency) }}</strong>
                </p>
                <div class="sales-actions">
                    @if ($abilities['quotes_update'] && $quote->statusEnum()->isEditable())
                        <a class="button button-primary" href="{{ route('sales.quotes.edit', ['quote' => $quote->id]) }}">{{ __('sales::ui.quotes.show.edit') }}</a>
                    @endif
                    <a class="button" href="{{ route('sales.quotes.index') }}">{{ __('sales::ui.quotes.show.back') }}</a>
                </div>
            </header>

            @include('sales::_nav')

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('sales'))
                <p class="notice notice-error" role="alert">{{ $errors->first('sales') }}</p>
            @endif
            @if (! $quote->statusEnum()->isEditable())
                <p class="notice">{{ __('sales::ui.quotes.show.read_only') }}</p>
            @endif

            <section class="sales-panel" aria-labelledby="sales-quote-information-title">
                <h2 id="sales-quote-information-title">{{ __('sales::ui.quotes.show.information') }}</h2>
                <dl class="sales-details">
                    <div><dt>{{ __('sales::ui.quotes.show.customer') }}</dt><dd>{{ $quote->customer_name }}</dd></div>
                    <div><dt>{{ __('sales::ui.quotes.show.valid_until') }}</dt><dd>{{ $quote->valid_until?->format('d/m/Y') ?? __('sales::ui.common.not_provided') }}</dd></div>
                    <div><dt>{{ __('sales::ui.quotes.show.created_at') }}</dt><dd>{{ $quote->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>{{ __('sales::ui.quotes.show.subtotal') }}</dt><dd>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->subtotal, '0', 2), $quote->currency) }}</dd></div>
                    <div><dt>{{ __('sales::ui.quotes.show.tax_total') }}</dt><dd>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->tax_total, '0', 2), $quote->currency) }}</dd></div>
                    <div><dt>{{ __('sales::ui.quotes.show.total') }}</dt><dd><strong>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $quote->total, '0', 2), $quote->currency) }}</strong></dd></div>
                    @if ($quote->sent_at)
                        <div><dt>{{ __('sales::ui.quotes.show.sent_at') }}</dt><dd>{{ $quote->sent_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($quote->accepted_at)
                        <div><dt>{{ __('sales::ui.quotes.show.accepted_at') }}</dt><dd>{{ $quote->accepted_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($quote->rejected_at)
                        <div><dt>{{ __('sales::ui.quotes.show.rejected_at') }}</dt><dd>{{ $quote->rejected_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    @if ($quote->cancelled_at)
                        <div><dt>{{ __('sales::ui.quotes.show.cancelled_at') }}</dt><dd>{{ $quote->cancelled_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                    <div><dt>{{ __('sales::ui.quotes.show.notes') }}</dt><dd class="sales-prewrap">{{ $quote->notes ?? __('sales::ui.common.not_provided') }}</dd></div>
                    @if ($quote->rejection_reason)
                        <div><dt>{{ __('sales::ui.quotes.show.rejection_reason') }}</dt><dd>{{ $quote->rejection_reason }}</dd></div>
                    @endif
                    @if ($quote->cancel_reason)
                        <div><dt>{{ __('sales::ui.quotes.show.cancel_reason') }}</dt><dd>{{ $quote->cancel_reason }}</dd></div>
                    @endif
                    @if ($quote->crm_opportunity_id)
                        <div>
                            <dt>{{ __('sales::ui.quotes.show.crm_opportunity') }}</dt>
                            <dd>
                                @if (\Illuminate\Support\Facades\Route::has('crm.opportunities.show'))
                                    <a class="sales-link" href="{{ route('crm.opportunities.show', ['opportunity' => $quote->crm_opportunity_id]) }}">{{ __('sales::ui.quotes.show.crm_opportunity_link') }}</a>
                                @else
                                    {{ $quote->crm_opportunity_id }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if ($quote->converted_order_id)
                        <div>
                            <dt>{{ __('sales::ui.quotes.show.converted_order') }}</dt>
                            <dd><a class="sales-link" href="{{ route('sales.orders.show', ['order' => $quote->converted_order_id]) }}">{{ __('sales::ui.orders.show.title') }}</a></dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($quote->status === 'draft' && $abilities['quotes_manage'])
                <section class="sales-panel" aria-labelledby="sales-quote-send-title">
                    <h2 id="sales-quote-send-title">{{ __('sales::ui.quotes.show.send_title') }}</h2>
                    <p class="field-hint">{{ __('sales::ui.quotes.show.send_hint') }}</p>
                    <form class="sales-stack-form" method="post" action="{{ route('sales.quotes.send', ['quote' => $quote->id]) }}">
                        @csrf
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('sales::ui.quotes.show.send_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($quote->status === 'sent' && $abilities['quotes_manage'])
                <div class="sales-split">
                    <section class="sales-panel" aria-labelledby="sales-quote-accept-title">
                        <h2 id="sales-quote-accept-title">{{ __('sales::ui.quotes.show.decision_title') }}</h2>
                        <p class="field-hint">{{ __('sales::ui.quotes.show.accept_hint') }}</p>
                        <form class="sales-stack-form" method="post" action="{{ route('sales.quotes.accept', ['quote' => $quote->id]) }}">
                            @csrf
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">{{ __('sales::ui.quotes.show.accept_submit') }}</button>
                            </div>
                        </form>
                    </section>

                    <section class="sales-panel" aria-labelledby="sales-quote-reject-title">
                        <h2 id="sales-quote-reject-title">{{ __('sales::ui.quotes.show.reject_title') }}</h2>
                        <form class="sales-stack-form" method="post" action="{{ route('sales.quotes.reject', ['quote' => $quote->id]) }}" onsubmit="return confirm('{{ __('sales::ui.quotes.show.reject_confirm') }}')">
                            @csrf
                            <div class="form-field">
                                <label for="reject-reason">{{ __('sales::ui.quotes.show.reason') }}</label>
                                <textarea id="reject-reason" name="reason" rows="3" maxlength="500">{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-actions">
                                <button class="button sales-danger-button" type="submit">{{ __('sales::ui.quotes.show.reject_submit') }}</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            @if ($quote->status === 'accepted' && $abilities['orders_create'])
                <section class="sales-panel" aria-labelledby="sales-quote-convert-title">
                    <h2 id="sales-quote-convert-title">{{ __('sales::ui.quotes.show.convert_title') }}</h2>
                    <p class="field-hint">{{ __('sales::ui.quotes.show.convert_hint') }}</p>
                    <form class="sales-stack-form" method="post" action="{{ route('sales.quotes.convert', ['quote' => $quote->id]) }}">
                        @csrf
                        <div class="sales-form-grid">
                            <div class="form-field">
                                <label for="convert-expected-date">{{ __('sales::ui.quotes.show.expected_delivery_date') }}</label>
                                <input id="convert-expected-date" name="expected_delivery_date" type="date" value="{{ old('expected_delivery_date') }}">
                                @error('expected_delivery_date')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="convert-warehouse">{{ __('sales::ui.quotes.show.warehouse_id') }}</label>
                                <select id="convert-warehouse" name="warehouse_id" aria-describedby="convert-warehouse-hint">
                                    <option value="">{{ __('sales::ui.quotes.show.warehouse_choose') }}</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                                <p id="convert-warehouse-hint" class="field-hint">{{ __('sales::ui.quotes.show.warehouse_hint') }}</p>
                                @error('warehouse_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-field">
                            <label for="convert-notes">{{ __('sales::ui.quotes.show.notes') }}</label>
                            <textarea id="convert-notes" name="notes" rows="2" maxlength="5000">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('sales::ui.quotes.show.convert_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            <section class="sales-panel" aria-labelledby="sales-quote-lines-title">
                <header class="sales-panel-heading">
                    <h2 id="sales-quote-lines-title">{{ __('sales::ui.quote_lines.section') }}</h2>
                    <span class="sales-count">{{ trans_choice('sales::ui.quote_lines.count', $lines->count(), ['count' => $lines->count()]) }}</span>
                </header>

                @if ($lines->isEmpty())
                    <div class="sales-empty">
                        <strong>{{ __('sales::ui.quote_lines.empty') }}</strong>
                    </div>
                @else
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('sales::ui.quote_lines.sku') }}</th>
                                    <th scope="col">{{ __('sales::ui.quote_lines.name') }}</th>
                                    <th scope="col">{{ __('sales::ui.quote_lines.quantity') }}</th>
                                    <th scope="col">{{ __('sales::ui.quote_lines.unit_price') }}</th>
                                    <th scope="col">{{ __('sales::ui.quote_lines.tax_rate') }}</th>
                                    <th scope="col">{{ __('sales::ui.quote_lines.line_total') }}</th>
                                    @if ($quote->status === 'draft' && $abilities['quotes_update'])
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
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $line->unit_price, '0', 2), $quote->currency) }}</td>
                                        <td>{{ rtrim(rtrim((string) $line->tax_rate, '0'), '.') }} %</td>
                                        <td>{{ \Afree\Sales\Http\Web\MoneyFormat::display(bcadd((string) $line->total_incl_tax, '0', 2), $quote->currency) }}</td>
                                        @if ($quote->status === 'draft' && $abilities['quotes_update'])
                                            <td>
                                                <form class="sales-inline-form" method="post" action="{{ route('sales.quotes.lines.update', ['quote' => $quote->id, 'line' => $line->id]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="sales-sr-only" for="quote-line-qty-{{ $line->id }}">{{ __('sales::ui.quote_lines.quantity') }}</label>
                                                    <input id="quote-line-qty-{{ $line->id }}" name="quantity" type="number" min="0.001" step="0.001" required value="{{ $line->quantity }}" aria-label="{{ __('sales::ui.quote_lines.quantity') }}">
                                                    <label class="sales-sr-only" for="quote-line-price-{{ $line->id }}">{{ __('sales::ui.quote_lines.unit_price') }}</label>
                                                    <input id="quote-line-price-{{ $line->id }}" name="unit_price" type="text" inputmode="decimal" value="{{ bcadd((string) $line->unit_price, '0', 2) }}" aria-label="{{ __('sales::ui.quote_lines.unit_price') }}">
                                                    <button class="button" type="submit">{{ __('sales::ui.quote_lines.update_submit') }}</button>
                                                </form>
                                                <form class="sales-inline-form" method="post" action="{{ route('sales.quotes.lines.destroy', ['quote' => $quote->id, 'line' => $line->id]) }}" onsubmit="return confirm('{{ __('sales::ui.quote_lines.remove_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button sales-danger-button" type="submit">{{ __('sales::ui.quote_lines.remove') }}</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($quote->status === 'draft' && $abilities['quotes_update'])
                    <form class="sales-inline-add" method="post" action="{{ route('sales.quotes.lines.store', ['quote' => $quote->id]) }}">
                        @csrf
                        <div class="sales-form-grid">
                            <div class="form-field">
                                <label for="quote-line-product">{{ __('sales::ui.quote_lines.product_id') }}</label>
                                <select id="quote-line-product" name="product_id" required aria-describedby="quote-line-product-hint">
                                    <option value="">{{ __('sales::ui.quote_lines.product_choose') }}</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-price="{{ bcadd((string) $product->salePrice, '0', 2) }}" @selected((string) old('product_id') === $product->id)>{{ $product->sku }} — {{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <p id="quote-line-product-hint" class="field-hint">{{ __('sales::ui.quote_lines.product_hint') }}</p>
                                @error('product_id')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="quote-line-quantity">{{ __('sales::ui.quote_lines.quantity') }}</label>
                                <input id="quote-line-quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}">
                                @error('quantity')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-field">
                                <label for="quote-line-price">{{ __('sales::ui.quote_lines.unit_price') }}</label>
                                <input id="quote-line-price" name="unit_price" type="text" inputmode="decimal" value="{{ old('unit_price') }}">
                                @error('unit_price')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">{{ __('sales::ui.quote_lines.add_submit') }}</button>
                        </div>
                    </form>
                @endif
            </section>

            @if ($quote->statusEnum()->canCancel() && $abilities['quotes_manage'])
                <section class="sales-panel" aria-labelledby="sales-quote-cancel-title">
                    <h2 id="sales-quote-cancel-title">{{ __('sales::ui.quotes.show.cancel_title') }}</h2>
                    <p class="field-hint">{{ __('sales::ui.quotes.show.cancel_hint') }}</p>
                    <form class="sales-stack-form" method="post" action="{{ route('sales.quotes.cancel', ['quote' => $quote->id]) }}" onsubmit="return confirm('{{ __('sales::ui.quotes.show.cancel_confirm') }}')">
                        @csrf
                        <div class="form-field">
                            <label for="quote-cancel-reason">{{ __('sales::ui.quotes.show.reason') }}</label>
                            <textarea id="quote-cancel-reason" name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-actions">
                            <button class="button sales-danger-button" type="submit">{{ __('sales::ui.quotes.show.cancel_submit') }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </section>

        <p class="page-footer"><a class="module-link" href="{{ route('sales.quotes.index') }}">← {{ __('sales::ui.quotes.show.back') }}</a></p>
    </div>
@endsection
