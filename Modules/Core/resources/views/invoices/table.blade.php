<div class="table-responsive">
    <table class="table app-table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col">Invoice</th>
                <th scope="col">Date</th>
                <th scope="col">Bill Period</th>
                @if ($showWorkspace)
                    <th scope="col">Workspace</th>
                @endif
                <th scope="col">Status</th>
                <th class="text-end" scope="col">Total</th>
                <th class="text-end" scope="col">Balance</th>
                <th class="text-end" scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $invoice)
                <tr>
                    <th scope="row">
                        <a href="{{ route($invoiceRoutePrefix.'.show', $invoice) }}">
                            {{ $invoice->number ?: 'Invoice #'.$invoice->id }}
                        </a>
                    </th>
                    <td scope="row">
                         {{ $invoice->created_at->format('d M Y') }}
                    </td>
                    <td class="text-nowrap">
                        {{ $invoice->period_start?->format('F, Y') ?? '—' }}
                    </td>
                    @if ($showWorkspace)
                        <td>{{ $invoice->tenant->name }}</td>
                    @endif

                    <td>
                        <span class="app-tag">{{ $invoice->displayStatus() }}</span>
                    </td>
                    <td class="text-end text-nowrap">{{ $invoice->currency }} {{ $invoice->total_amount }}</td>
                    <td class="text-end text-nowrap">{{ $invoice->balance_amount }}</td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end gap-2 text-nowrap">
                            <a
                                class="btn btn-outline-secondary btn-sm app-action-button"
                                href="{{ route($invoiceRoutePrefix.'.show', $invoice) }}"
                                aria-label="View invoice {{ $invoice->number ?: $invoice->id }}"
                                title="View invoice"
                            >
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </a>
                            @if ($showWorkspace && $canRecordPayment && $invoice->isPayable() && $invoice->outstandingMinor() > 0)
                                <button class="btn btn-outline-success app-action-button app-invoice-payment-action" type="button"
                                    data-bs-toggle="modal" data-bs-target="#invoice-payment-modal"
                                    data-invoice-id="{{ $invoice->getKey() }}"
                                    data-invoice-label="{{ $invoice->number ?: 'Invoice #'.$invoice->getKey() }}"
                                    data-invoice-workspace="{{ $invoice->tenant->name }}"
                                    data-invoice-currency="{{ $invoice->currency }}"
                                    data-invoice-balance="{{ $invoice->balance_amount }}"
                                    aria-label="Record payment for invoice {{ $invoice->number ?: $invoice->getKey() }}"
                                    title="Record payment">
                                    <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                                </button>
                            @endif
                            @can('issue', $invoice)
                                <form action="{{ route('core.invoices.issue', $invoice) }}" method="POST" data-confirm="Issue this invoice? Its details will become final.">
                                    @csrf
                                    <button class="btn btn-outline-primary btn-sm" type="submit">Issue</button>
                                </form>
                            @endcan
                            @can('update', $invoice)
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('core.invoices.edit', $invoice) }}">Edit</a>
                            @endcan
                            @can('delete', $invoice)
                                <form action="{{ route('core.invoices.destroy', $invoice) }}" method="POST"
                                    data-confirm="Delete this unpaid invoice and its line items?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
