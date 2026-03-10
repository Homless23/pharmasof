<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CurrentPharmacy;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $pharmacyId = $this->resolvePharmacyId($request);
        $query = $this->buildFilteredQuery($request, $pharmacyId);

        return view('admin.audit-logs.index', [
            'rows' => $query->paginate(100)->withQueryString(),
            'users' => User::query()
                ->where('pharmacy_id', $pharmacyId)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'filters' => [
                'user_id' => $request->query('user_id'),
                'event' => $request->query('event'),
                'table_name' => $request->query('table_name'),
                'from' => $request->query('from'),
                'to' => $request->query('to'),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $pharmacyId = $this->resolvePharmacyId($request);
        $rows = $this->buildFilteredQuery($request, $pharmacyId)->limit(5000)->get()->map(fn (ActivityLog $row): array => [
            'time' => (string) $row->created_at,
            'user' => (string) ($row->user?->name ?? 'system'),
            'event' => (string) $row->event,
            'summary' => (string) $row->summary,
            'table_name' => (string) $row->table_name,
            'record_id' => (int) $row->record_id,
            'old_values' => json_encode($row->old_values, JSON_UNESCAPED_UNICODE),
            'new_values' => json_encode($row->new_values, JSON_UNESCAPED_UNICODE),
            'ip_address' => (string) $row->ip_address,
        ])->all();

        $generatedAt = now()->toDateTimeString();
        $checksum = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
        $filename = 'audit_logs_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($rows, $generatedAt, $checksum): void {
            $out = fopen('php://output', 'wb');
            if ($rows !== []) {
                fputcsv($out, array_keys($rows[0]));
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row));
                }
            } else {
                fputcsv($out, ['No data']);
            }

            fputcsv($out, []);
            fputcsv($out, ['metadata', 'generated_at', $generatedAt]);
            fputcsv($out, ['metadata', 'rows', count($rows)]);
            fputcsv($out, ['metadata', 'checksum_sha256', $checksum]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportPdf(Request $request)
    {
        $pharmacyId = $this->resolvePharmacyId($request);
        $rows = $this->buildFilteredQuery($request, $pharmacyId)->limit(2000)->get();
        $mappedRows = $rows->map(fn (ActivityLog $row): array => [
            'time' => (string) $row->created_at,
            'user' => (string) ($row->user?->name ?? 'system'),
            'event' => (string) $row->event,
            'summary' => (string) $row->summary,
            'target' => $row->table_name.' #'.$row->record_id,
            'old_values' => json_encode($row->old_values, JSON_UNESCAPED_UNICODE),
            'new_values' => json_encode($row->new_values, JSON_UNESCAPED_UNICODE),
            'ip_address' => (string) $row->ip_address,
        ])->all();

        $generatedAt = now()->toDateTimeString();
        $checksum = hash('sha256', json_encode($mappedRows, JSON_THROW_ON_ERROR));
        $pdf = Pdf::loadView('admin.audit-logs.pdf', [
            'rows' => $mappedRows,
            'generatedAt' => $generatedAt,
            'checksum' => $checksum,
            'filters' => [
                'user_id' => $request->query('user_id'),
                'event' => $request->query('event'),
                'table_name' => $request->query('table_name'),
                'from' => $request->query('from'),
                'to' => $request->query('to'),
            ],
        ]);

        return $pdf->download('audit_logs_'.now()->format('Ymd_His').'.pdf');
    }

    private function buildFilteredQuery(Request $request, int $pharmacyId)
    {
        $query = ActivityLog::query()
            ->where('pharmacy_id', $pharmacyId)
            ->with('user')
            ->orderByDesc('created_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }
        if ($request->filled('event')) {
            $query->where('event', (string) $request->query('event'));
        }
        if ($request->filled('table_name')) {
            $query->where('table_name', (string) $request->query('table_name'));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('to'));
        }

        return $query;
    }

    private function resolvePharmacyId(Request $request): int
    {
        $pharmacyId = (int) ($request->session()->get('pharmacy_id')
            ?: $request->user()?->pharmacy_id
            ?: app(CurrentPharmacy::class)->id());

        app(CurrentPharmacy::class)->set($pharmacyId ?: null);

        return $pharmacyId;
    }
}
