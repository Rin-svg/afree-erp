@extends('layouts.app')

@section('title', $order->reference.' | Afree-ERP')
@section('breadcrumb', 'Commande d’achat')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
@endsection

@section('content')
    <div class="billing-page">
        <section class="page-section" aria-labelledby="purchase-order-show-title">
            <header class="page-heading">
                <p class="billing-eyebrow">Commande d’achat</p>
                <h1 id="purchase-order-show-title">{{ $order->reference }}</h1>
                <p class="billing-subtitle">
                    <span class="billing-status billing-status-{{ $order->status->value }}">{{ $order->status->label() }}</span>
                    <strong>{{ number_format((float) $order->total_amount, 2, ',', ' ') }} {{ $order->currency }}</strong>
                </p>
                <div class="billing-actions">
                    <a class="button" href="{{ route('purchase.orders.index') }}">Retour aux commandes d’achat</a>
                </div>
            </header>

            @if (session('status'))
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('purchase') || $errors->has('lines'))
                <p class="notice notice-error" role="alert">{{ $errors->first('purchase') ?: $errors->first('lines') }}</p>
            @endif

            <section class="billing-panel" aria-labelledby="purchase-info-title">
                <h2 id="purchase-info-title">Informations</h2>
                <dl class="billing-details">
                    <div><dt>Fournisseur</dt><dd>{{ $supplier?->name ?? $order->supplier_name }}</dd></div>
                    <div><dt>Livraison prévue</dt><dd>{{ $order->expected_delivery_on?->format('d/m/Y') ?? 'Non précisée' }}</dd></div>
                    <div><dt>Créée le</dt><dd>{{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div><dt>Notes</dt><dd class="billing-prewrap">{{ $order->notes ?? 'Non précisées' }}</dd></div>
                    @if ($order->cancel_reason)
                        <div><dt>Motif de l’annulation</dt><dd>{{ $order->cancel_reason }}</dd></div>
                    @endif
                </dl>
            </section>

            @if (in_array($order->status, [\Afree\Purchase\Domain\PurchaseOrderStatus::Draft, \Afree\Purchase\Domain\PurchaseOrderStatus::PendingApproval], true) && $abilities['approve'])
                <section class="billing-panel" aria-labelledby="purchase-approve-title">
                    <h2 id="purchase-approve-title">Approbation</h2>
                    @if ($isCreator)
                        <p class="field-hint">Vous avez créé cette commande : un autre utilisateur doit l’approuver.</p>
                    @else
                        <p class="field-hint">Une commande approuvée peut être réceptionnée, totalement ou partiellement.</p>
                        <form class="billing-stack-form" method="post" action="{{ route('purchase.orders.approve', ['order' => $order->id]) }}">
                            @csrf
                            <div class="form-actions">
                                <button class="button button-primary" type="submit">Approuver la commande</button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif

            <section class="billing-panel" aria-labelledby="purchase-lines-title">
                <header class="billing-panel-heading">
                    <h2 id="purchase-lines-title">Lignes de la commande</h2>
                    <span class="billing-count">{{ $order->lines->count() }} ligne(s)</span>
                </header>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Désignation</th>
                                <th scope="col">Quantité commandée</th>
                                <th scope="col">Quantité reçue</th>
                                <th scope="col">Reste à recevoir</th>
                                <th scope="col">Prix unitaire</th>
                                <th scope="col">Total ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->lines as $line)
                                <tr>
                                    <td>{{ $line->description }}</td>
                                    <td>{{ $line->quantity_ordered }}</td>
                                    <td>{{ $line->quantity_received }}</td>
                                    <td>{{ number_format($line->remainingQuantity(), 3, ',', ' ') }}</td>
                                    <td>{{ number_format((float) $line->unit_price, 2, ',', ' ') }} {{ $order->currency }}</td>
                                    <td>{{ number_format((float) $line->line_total, 2, ',', ' ') }} {{ $order->currency }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($order->receipts->isNotEmpty())
                <section class="billing-panel" aria-labelledby="purchase-receipts-title">
                    <h2 id="purchase-receipts-title">Réceptions</h2>
                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Référence</th>
                                    <th scope="col">Date de réception</th>
                                    <th scope="col">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->receipts as $receipt)
                                    <tr>
                                        <td>{{ $receipt->reference }}</td>
                                        <td>{{ $receipt->received_on instanceof \Illuminate\Support\Carbon ? $receipt->received_on->format('d/m/Y') : (string) $receipt->received_on }}</td>
                                        <td>{{ $receipt->notes ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @php
                $remainingLines = $order->lines->filter(fn ($line) => $line->remainingQuantity() > 0);
                $canReceive = in_array($order->status, [\Afree\Purchase\Domain\PurchaseOrderStatus::Approved, \Afree\Purchase\Domain\PurchaseOrderStatus::PartiallyReceived], true);
            @endphp
            @if ($canReceive && $abilities['receive'] && $remainingLines->isNotEmpty())
                <section class="billing-panel" aria-labelledby="purchase-receive-title">
                    <h2 id="purchase-receive-title">Réceptionner la marchandise</h2>
                    <p class="field-hint">Saisissez les quantités réellement livrées. Une réception partielle laisse la commande ouverte.</p>
                    <form class="billing-stack-form" method="post" action="{{ route('purchase.orders.receipts.store', ['order' => $order->id]) }}">
                        @csrf
                        <div class="billing-form-grid">
                            <div class="form-field">
                                <label for="receipt-reference">Référence du bon de réception</label>
                                <input id="receipt-reference" name="reference" type="text" maxlength="32" required value="{{ old('reference', 'GR-'.now()->format('Ymd-His')) }}">
                                @error('reference')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-field">
                                <label for="receipt-date">Date de réception</label>
                                <input id="receipt-date" name="received_on" type="date" required value="{{ old('received_on', now()->toDateString()) }}">
                                @error('received_on')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-field">
                                <label for="receipt-warehouse">Entrepôt de destination</label>
                                <select id="receipt-warehouse" name="warehouse_id">
                                    <option value="">— Aucun entrepôt —</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">Désignation</th>
                                        <th scope="col">Reste à recevoir</th>
                                        <th scope="col">Quantité reçue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($remainingLines as $line)
                                        <tr>
                                            <td>{{ $line->description }}</td>
                                            <td>{{ number_format($line->remainingQuantity(), 3, ',', ' ') }}</td>
                                            <td>
                                                <input type="hidden" name="lines[{{ $loop->index }}][order_line_id]" value="{{ $line->id }}">
                                                <label class="billing-sr-only" for="receipt-qty-{{ $line->id }}">Quantité reçue</label>
                                                <input id="receipt-qty-{{ $line->id }}" name="lines[{{ $loop->index }}][quantity_received]" type="number" min="0" step="0.001" max="{{ $line->remainingQuantity() }}" value="{{ old('lines.'.$loop->index.'.quantity_received', 0) }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-field">
                            <label for="receipt-notes">Notes</label>
                            <textarea id="receipt-notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                        </div>
                        <div class="form-actions">
                            <button class="button button-primary" type="submit">Enregistrer la réception</button>
                        </div>
                    </form>
                </section>
            @endif

            @php
                $cancellable = in_array($order->status, [\Afree\Purchase\Domain\PurchaseOrderStatus::Draft, \Afree\Purchase\Domain\PurchaseOrderStatus::PendingApproval, \Afree\Purchase\Domain\PurchaseOrderStatus::Approved, \Afree\Purchase\Domain\PurchaseOrderStatus::Rejected], true);
            @endphp
            @if ($cancellable && $abilities['cancel'])
                <section class="billing-panel" aria-labelledby="purchase-cancel-title">
                    <h2 id="purchase-cancel-title">Annuler la commande</h2>
                    <form class="billing-stack-form" method="post" action="{{ route('purchase.orders.cancel', ['order' => $order->id]) }}" onsubmit="return confirm('Annuler définitivement cette commande ?')">
                        @csrf
                        <div class="form-field">
                            <label for="purchase-cancel-reason">Motif (facultatif)</label>
                            <textarea id="purchase-cancel-reason" name="reason" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                        </div>
                        <div class="form-actions">
                            <button class="button billing-danger-button" type="submit">Annuler la commande</button>
                        </div>
                    </form>
                </section>
            @endif
        </section>
    </div>
@endsection
