<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Refund;
use App\Models\Sale;
use App\Support\CurrentPharmacy;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type', 'sales');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $summary = null;
        if (in_array($type, ['sales', 'profit', 'reconciliation'])) {
            $summary = $this->reconciliationRows($from, $to)[0] ?? null;
        }

        return view('reports.index', [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'rows' => $this->buildRows($type, $from, $to),
            'summary' => $summary,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->query('type', 'sales');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $rows = $this->buildRows($type, $from, $to);
        $generatedAt = now()->toDateTimeString();
        $checksum = $this->buildChecksum($type, $from, $to, $rows);

        $headers = ['Content-Type' => 'text/csv'];
        $filename = "report_{$type}_{$from}_{$to}.csv";

        return response()->streamDownload(function () use ($rows, $type, $from, $to, $generatedAt, $checksum): void {
            $out = fopen('php://output', 'wb');
            if ($rows === []) {
                fputcsv($out, ['No data']);
            } else {
                fputcsv($out, array_keys($rows[0]));
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row));
                }
            }
            fputcsv($out, []);
            fputcsv($out, ['metadata', 'report_type', $type]);
            fputcsv($out, ['metadata', 'from', $from]);
            fputcsv($out, ['metadata', 'to', $to]);
            fputcsv($out, ['metadata', 'generated_at', $generatedAt]);
            fputcsv($out, ['metadata', 'rows', count($rows)]);
            fputcsv($out, ['metadata', 'checksum_sha256', $checksum]);
            fclose($out);
        }, $filename, $headers);
    }

    public function exportPdf(Request $request)
    {
        $type = $request->query('type', 'sales');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $rows = $this->buildRows($type, $from, $to);
        $generatedAt = now()->toDateTimeString();
        $checksum = $this->buildChecksum($type, $from, $to, $rows);

        $pdf = Pdf::loadView('reports.pdf', [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'generatedAt' => $generatedAt,
            'checksum' => $checksum,
        ]);

        return $pdf->download("report_{$type}_{$from}_{$to}.pdf");
    }

    private function buildRows(string $type, string $from, string $to): array
    {
        return match ($type) {
            'profit' => $this->profitRows($from, $to),
            'stock' => $this->stockRows(),
            'expiry' => $this->expiryRows(),
            'top-products' => $this->topProductsRows($from, $to),
            'reconciliation' => $this->reconciliationRows($from, $to),
            default => $this->salesRows($from, $to),
        };
    }

    private function salesRows(string $from, string $to): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        return Sale::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderByDesc('sold_at')
            ->limit(500)
            ->get(['id', 'sale_number', 'sold_at', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'status'])
            ->map(fn (Sale $sale): array => $sale->toArray())
            ->all();
    }

    private function profitRows(string $from, string $to): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        $sales = Sale::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->with('items.batch')
            ->get();

        $rows = [];
        foreach ($sales as $sale) {
            $cost = 0.0;
            foreach ($sale->items as $item) {
                $cost += (float) ($item->batch->purchase_price ?? 0) * $item->quantity;
            }

            $rows[] = [
                'id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'sold_at' => $sale->sold_at?->toDateTimeString(),
                'revenue' => (float) $sale->total_amount,
                'estimated_cost' => round($cost, 2),
                'estimated_profit' => round(((float) $sale->total_amount) - $cost, 2),
            ];
        }

        return $rows;
    }

    private function stockRows(): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        return Medicine::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->with('batches')
            ->get()
            ->map(function (Medicine $medicine): array {
            return [
                'sku' => $medicine->sku,
                'name' => $medicine->name,
                'qty_total' => $medicine->batches->sum('quantity_remaining'),
                'reorder_level' => $medicine->reorder_level,
            ];
            })->all();
    }

    private function expiryRows(): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        return Batch::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->with('medicine')
            ->orderBy('expiry_date')
            ->limit(500)
            ->get()
            ->map(function (Batch $batch): array {
            return [
                'medicine' => $batch->medicine?->name,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date ? \Carbon\Carbon::parse($batch->expiry_date)->toDateString() : null,
                'quantity_remaining' => $batch->quantity_remaining,
            ];
            })->all();
    }

    private function topProductsRows(string $from, string $to): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('medicines', 'medicines.id', '=', 'sale_items.medicine_id')
            ->whereBetween('sales.sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($pharmacyId, fn ($query) => $query->where('sales.pharmacy_id', $pharmacyId))
            ->groupBy('medicines.id', 'medicines.name')
            ->selectRaw('medicines.name as medicine, SUM(sale_items.quantity) as qty_sold, SUM(sale_items.line_total) as revenue')
            ->orderByDesc('qty_sold')
            ->limit(20)
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();
    }

    private function reconciliationRows(string $from, string $to): array
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        $salesInRange = Sale::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59']);

        $grossBooked = (clone $salesInRange)
            ->whereIn('status', ['completed', 'refunded'])
            ->sum('total_amount');
        $voidedTotal = (clone $salesInRange)
            ->where('status', 'voided')
            ->sum('total_amount');
        $refundTotal = Refund::query()
            ->when($pharmacyId, fn ($query) => $query->where('pharmacy_id', $pharmacyId))
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('total_amount');
        $paymentsCollected = (clone $salesInRange)
            ->whereIn('status', ['completed', 'refunded'])
            ->sum(DB::raw('GREATEST(COALESCE(paid_amount,0) - COALESCE(change_amount,0), 0)'));
        $creditOutstanding = (clone $salesInRange)
            ->whereIn('status', ['completed', 'refunded'])
            ->where('payment_method', 'credit')
            ->sum(DB::raw('GREATEST(total_amount - COALESCE(paid_amount,0), 0)'));

        return [[
            'from' => $from,
            'to' => $to,
            'transactions_total' => (clone $salesInRange)->count(),
            'gross_booked' => round((float) $grossBooked, 2),
            'voided_total' => round((float) $voidedTotal, 2),
            'refund_total' => round((float) $refundTotal, 2),
            'net_sales' => round((float) $grossBooked - (float) $refundTotal, 2),
            'payments_collected' => round((float) $paymentsCollected, 2),
            'credit_outstanding' => round((float) $creditOutstanding, 2),
        ]];
    }

    private function buildChecksum(string $type, string $from, string $to, array $rows): string
    {
        return hash('sha256', json_encode([
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
        ], JSON_THROW_ON_ERROR));
    }
}
