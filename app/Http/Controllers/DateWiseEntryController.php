<?php

namespace App\Http\Controllers;

use App\Models\DailyEntry;
use App\Models\LedgerTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Date wise entries modal on the customers, suppliers and daily pages.
 * Returns the entries between two dates as JSON. One date = that single day.
 */
class DateWiseEntryController extends Controller
{
    public function customers(Request $request)
    {
        $types = [
            'SALE' => ['Sale', 'danger'],
            'CASH_GIVEN' => ['Cash Given', 'warning'],
            'CUSTOMER_PAYMENT' => ['Payment', 'success'],
        ];

        return $this->ledgerEntries($request, 'REGULAR_CUSTOMER', 'customers.show', $types);
    }

    public function suppliers(Request $request)
    {
        $types = [
            'PURCHASE' => ['Purchase', 'danger'],
            'SUPPLIER_PAYMENT' => ['Payment', 'success'],
        ];

        return $this->ledgerEntries($request, 'SUPPLIER', 'suppliers.show', $types);
    }

    public function daily(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $query = DailyEntry::with('client')
            ->where('status', 'POSTED')
            ->whereBetween('entry_date', [$from, $to]);

        $totals = [
            ['label' => 'Total', 'value' => $this->money((clone $query)->sum('total_amount')), 'class' => 'dark'],
            ['label' => 'Paid', 'value' => $this->money((clone $query)->sum('paid_amount')), 'class' => 'success'],
            ['label' => 'Remaining', 'value' => $this->money((clone $query)->sum('remaining_amount')), 'class' => 'danger'],
        ];

        $statusColours = ['PAID' => 'success', 'PARTIAL' => 'warning', 'UNPAID' => 'danger', 'ADVANCE' => 'info'];

        $entries = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(50);

        $rows = $entries->map(fn ($entry) => [
            'date' => $entry->entry_date->format('d M Y'),
            'name' => $entry->customer_name,
            'url' => null,
            'shop' => $entry->client?->name,
            'type' => $entry->payment_status,
            'type_class' => $statusColours[$entry->payment_status] ?? 'secondary',
            'amounts' => [
                $this->money($entry->total_amount),
                $this->money($entry->paid_amount),
                $this->money($entry->remaining_amount),
            ],
        ]);

        return $this->response($from, $to, $entries, $rows, $totals);
    }

    private function ledgerEntries(Request $request, string $partyType, string $showRoute, array $types)
    {
        [$from, $to] = $this->dateRange($request);

        $query = LedgerTransaction::with(['contact', 'client'])
            ->where('status', 'POSTED')
            ->whereBetween('transaction_date', [$from, $to])
            ->whereHas('contact', fn ($q) => $q->where('type', $partyType));

        $totals = [];
        foreach ($types as $type => [$label, $class]) {
            $sum = (clone $query)->where('transaction_type', $type)->sum('amount');
            $totals[] = ['label' => $label, 'value' => $this->money($sum), 'class' => $class];
        }

        $entries = $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(50);

        $rows = $entries->map(fn ($tx) => [
            'date' => $tx->transaction_date->format('d M Y'),
            'name' => $tx->contact->name,
            'url' => route($showRoute, $tx->contact_id),
            'shop' => $tx->client?->name,
            'type' => $types[$tx->transaction_type][0] ?? $tx->transaction_type,
            'type_class' => $types[$tx->transaction_type][1] ?? 'secondary',
            'amounts' => [$this->money($tx->amount)],
        ]);

        return $this->response($from, $to, $entries, $rows, $totals);
    }

    private function response(string $from, string $to, $entries, $rows, array $totals)
    {
        $label = $from === $to
            ? Carbon::parse($from)->format('d M Y')
            : Carbon::parse($from)->format('d M Y') . ' – ' . Carbon::parse($to)->format('d M Y');

        return response()->json([
            'from' => $from,
            'to' => $to,
            'label' => $label,
            'count' => $entries->total(),
            'totals' => $totals,
            'rows' => $rows,
            'next_page' => $entries->hasMorePages() ? $entries->currentPage() + 1 : null,
            // Super admin without a shop selected in the header sees all shops, so show which shop each entry is from
            'show_shop' => auth()->user()->isSuperAdmin() && !session('active_client_id'),
        ]);
    }

    /**
     * Returns [from, to] as Y-m-d. If only one date is given, both are that date.
     * If the dates are in the wrong order, they are swapped.
     */
    private function dateRange(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_without:to'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'from.required_without' => 'Please select at least one date.',
            'from.date_format' => 'Please select a valid From date.',
            'to.date_format' => 'Please select a valid To date.',
        ]);

        $from = $request->input('from') ?: $request->input('to');
        $to = $request->input('to') ?: $from;

        return $from > $to ? [$to, $from] : [$from, $to];
    }

    private function money($amount): string
    {
        return '₹' . number_format((float) $amount, 2);
    }
}
