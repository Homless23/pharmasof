<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use App\Services\PosQueueService;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\SaleService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('pos:replay-queue {--limit=50}', function (PosQueueService $service) {
    $processed = $service->replayPending((int) $this->option('limit'));
    $this->info("Processed {$processed} queued POS sales.");
})->purpose('Replay queued POS checkouts');

Artisan::command('demo:seed-pos', function () {
    foreach (['Owner', 'Manager', 'Pharmacist', 'Cashier'] as $roleName) {
        Role::query()->firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['description' => $roleName.' role']
        );
    }

    $users = [
        ['Owner', 'owner@example.com'],
        ['Manager', 'manager@example.com'],
        ['Pharmacist', 'pharmacist@example.com'],
        ['Cashier', 'cashier@example.com'],
    ];

    foreach ($users as [$roleName, $email]) {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $roleName, 'password' => 'password']
        );
        $user->update(['name' => $roleName, 'password' => 'password']);
        $role = Role::query()->where('name', $roleName)->first();
        if ($role) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }

    $pharmacyId = (int) (Pharmacy::query()->value('id') ?? 1);
    Setting::query()->updateOrCreate(['pharmacy_id' => $pharmacyId, 'key' => 'sale.tax_rate'], ['value' => '13', 'value_type' => 'float']);
    Setting::query()->updateOrCreate(['pharmacy_id' => $pharmacyId, 'key' => 'sale.max_line_discount_pct'], ['value' => '25', 'value_type' => 'int']);
    Setting::query()->updateOrCreate(['pharmacy_id' => $pharmacyId, 'key' => 'sale.max_bill_discount_pct'], ['value' => '20', 'value_type' => 'int']);

    $catalog = [
        ['DEMO-POS-001', 'Demo Paracetamol', '500mg', 500, 0.50, 1.00, 365, 10],
        ['DEMO-POS-002', 'Demo Amoxicillin', '250mg', 120, 2.00, 3.50, 210, 20],
        ['DEMO-POS-003', 'Demo Vitamin C', '1000mg', 60, 1.50, 2.75, 45, 15], // near-expiry alert item
    ];

    foreach ($catalog as [$sku, $name, $strength, $qty, $purchase, $selling, $expiryDays, $reorder]) {
        $medicine = Medicine::query()->firstOrCreate(
            ['sku' => $sku],
            [
                'name' => $name,
                'generic_name' => $name,
                'dosage_form' => 'Tablet',
                'strength' => $strength,
                'reorder_level' => $reorder,
                'is_active' => true,
            ]
        );
        $medicine->update([
            'name' => $name,
            'strength' => $strength,
            'reorder_level' => $reorder,
            'is_active' => true,
        ]);

        $batchNumber = 'DEMO-'.$sku.'-B1';
        Batch::query()->updateOrCreate(
            ['medicine_id' => $medicine->id, 'batch_number' => $batchNumber],
            [
                'quantity_received' => $qty,
                'quantity_remaining' => $qty,
                'purchase_price' => $purchase,
                'selling_price' => $selling,
                'expiry_date' => now()->addDays($expiryDays)->toDateString(),
                'received_at' => now()->toDateString(),
                'supplier_name' => 'Demo Supplier',
            ]
        );
    }

    $patient = Patient::query()->firstOrCreate(
        ['patient_code' => 'DEMO-PAT-001'],
        ['first_name' => 'Demo', 'last_name' => 'Patient', 'is_active' => true]
    );
    $prescription = Prescription::query()->firstOrCreate(
        ['prescription_number' => 'DEMO-RX-001'],
        [
            'patient_id' => $patient->id,
            'prescribed_on' => now()->toDateString(),
            'status' => 'pending',
        ]
    );
    $rxMedicine = Medicine::query()->where('sku', 'DEMO-POS-002')->first();
    if ($rxMedicine) {
        PrescriptionItem::query()->updateOrCreate(
            ['prescription_id' => $prescription->id, 'medicine_id' => $rxMedicine->id],
            ['prescribed_quantity' => 2, 'dispensed_quantity' => 0, 'dosage_instructions' => 'After meal']
        );
    }

    $this->info('POS demo dataset ready (users, medicines, batches, patient, prescription).');
})->purpose('Seed a deterministic POS demo medicine and batch for automation');

Artisan::command('pos:smoke {--seed-demo}', function (SaleService $sales) {
    if ($this->option('seed-demo')) {
        $this->call('demo:seed-pos');
    }

    $cashier = User::query()->where('email', 'cashier@example.com')->first();
    $manager = User::query()->where('email', 'manager@example.com')->first();
    if (! $cashier || ! $manager) {
        $this->error('Required demo users are missing. Run: php artisan demo:seed-pos');
        return 1;
    }

    $med = Medicine::query()->where('sku', 'DEMO-POS-001')->first();
    if (! $med) {
        $this->error('Demo medicine missing. Run: php artisan demo:seed-pos');
        return 1;
    }

    $quote = $sales->quote([[
        'medicine_id' => $med->id,
        'quantity' => 2,
        'unit_price' => 1.00,
        'line_discount' => 0,
        'tax_exempt' => false,
    ]], 0);
    if ((float) $quote['total_amount'] <= 0) {
        $this->error('Quote failed: non-positive total.');
        return 1;
    }

    $sale = $sales->complete([
        'sold_by' => $cashier->id,
        'payment_method' => 'cash',
        'paid_amount' => (float) $quote['total_amount'],
        'idempotency_key' => 'SMOKE-'.now()->format('YmdHis'),
        'lines' => [[
            'medicine_id' => $med->id,
            'quantity' => 2,
            'unit_price' => 1.00,
            'line_discount' => 0,
            'tax_exempt' => false,
        ]],
    ]);

    if ($sale->status !== 'completed') {
        $this->error('Sale completion failed.');
        return 1;
    }

    $voided = $sales->voidSale($sale->sale_number, $manager->id, 'smoke rollback');
    if ($voided->status !== 'voided') {
        $this->error('Sale void rollback failed.');
        return 1;
    }

    $processed = app(PosQueueService::class)->replayPending(10);

    $this->info('POS smoke passed.');
    $this->line('Sale number: '.$sale->sale_number);
    $this->line('Queue replay processed: '.$processed);

    return 0;
})->purpose('Run POS smoke checks (quote, checkout, void, queue replay)');

Artisan::command('app:pharmacy-assignment-audit {--fix}', function () {
    $cashierRole = Role::query()->firstOrCreate(
        ['name' => 'Cashier', 'guard_name' => 'web'],
        ['description' => 'Cashier role']
    );

    $unassigned = User::query()
        ->doesntHave('roles')
        ->get();

    if ($this->option('fix') && $unassigned->count() > 0) {
        foreach ($unassigned as $user) {
            $user->roles()->syncWithoutDetaching([$cashierRole->id]);
        }
        $this->info("Assigned Cashier role to {$unassigned->count()} unassigned user(s).");
    }

    $count = User::query()->doesntHave('roles')->count();
    $this->line("unassigned_users={$count}");

    return $count === 0 ? 0 : 1;
})->purpose('Audit users without role assignments and optionally auto-fix');

Artisan::command('app:inventory-integrity-audit {--details}', function () {
    $soldByBatch = DB::table('sale_items as si')
        ->join('sales as s', 's.id', '=', 'si.sale_id')
        ->whereIn('s.status', ['completed', 'refunded'])
        ->groupBy('si.batch_id')
        ->selectRaw('si.batch_id, SUM(si.quantity) as sold_qty');

    $refundedByBatch = DB::table('refund_items')
        ->groupBy('batch_id')
        ->selectRaw('batch_id, SUM(quantity) as refunded_qty');

    $rows = DB::table('batches as b')
        ->leftJoinSub($soldByBatch, 'sold', fn ($join) => $join->on('sold.batch_id', '=', 'b.id'))
        ->leftJoinSub($refundedByBatch, 'refunded', fn ($join) => $join->on('refunded.batch_id', '=', 'b.id'))
        ->join('medicines as m', 'm.id', '=', 'b.medicine_id')
        ->selectRaw(
            'b.id as batch_id, m.name as medicine, b.batch_number, b.quantity_received, b.quantity_remaining,'.
            'COALESCE(sold.sold_qty, 0) as sold_qty, COALESCE(refunded.refunded_qty, 0) as refunded_qty,'.
            '(b.quantity_received - COALESCE(sold.sold_qty, 0) + COALESCE(refunded.refunded_qty, 0)) as expected_qty'
        )
        ->whereRaw(
            'b.quantity_remaining < 0 OR b.quantity_remaining <> '.
            '(b.quantity_received - COALESCE(sold.sold_qty, 0) + COALESCE(refunded.refunded_qty, 0))'
        )
        ->orderBy('b.id')
        ->get();

    if ($rows->isNotEmpty()) {
        $this->error('inventory-integrity-audit: FAIL');
        $this->line('mismatch_count='.$rows->count());
        if ($this->option('details')) {
            $this->table(
                ['Batch', 'Medicine', 'Batch #', 'Received', 'Sold', 'Refunded', 'Expected', 'Remaining'],
                $rows->map(fn ($row): array => [
                    $row->batch_id,
                    $row->medicine,
                    $row->batch_number,
                    $row->quantity_received,
                    $row->sold_qty,
                    $row->refunded_qty,
                    $row->expected_qty,
                    $row->quantity_remaining,
                ])->all()
            );
        }
        return 1;
    }

    $this->info('inventory-integrity-audit: PASS');
    $this->line('mismatch_count=0');
    return 0;
})->purpose('Audit stock integrity against received, sold, and refunded quantities');

Artisan::command('app:deployment-health-check {--require-e2e}', function () {
    $checks = [];

    try {
        DB::connection()->getPdo();
        $checks[] = ['Database connection', 'PASS', 'Connected'];
    } catch (\Throwable $e) {
        $checks[] = ['Database connection', 'FAIL', $e->getMessage()];
    }

    $manifestExists = file_exists(public_path('build/manifest.json'));
    $checks[] = ['Vite manifest', $manifestExists ? 'PASS' : 'FAIL', public_path('build/manifest.json')];

    try {
        $status = Artisan::call('migrate:status');
        $ok = ($status === 0);
        $checks[] = ['Migration status command', $ok ? 'PASS' : 'FAIL', 'migrate:status exit='.$status];
    } catch (\Throwable $e) {
        $checks[] = ['Migration status command', 'FAIL', $e->getMessage()];
    }

    $unassigned = User::query()->doesntHave('roles')->count();
    $checks[] = ['Unassigned users', $unassigned === 0 ? 'PASS' : 'FAIL', "count={$unassigned}"];

    $env = (string) config('app.env');
    $debug = (bool) config('app.debug');
    $nonProdEnv = in_array($env, ['local', 'testing'], true);
    $checks[] = ['Debug policy', (! $nonProdEnv && $debug) ? 'FAIL' : 'PASS', "env={$env},debug=".($debug ? 'on' : 'off')];

    try {
        $inventoryAudit = Artisan::call('app:inventory-integrity-audit');
        $checks[] = ['Inventory integrity', $inventoryAudit === 0 ? 'PASS' : 'FAIL', 'app:inventory-integrity-audit exit='.$inventoryAudit];
    } catch (\Throwable $e) {
        $checks[] = ['Inventory integrity', 'FAIL', $e->getMessage()];
    }

    $requireE2e = (bool) $this->option('require-e2e');
    $e2eEvidencePath = storage_path('logs/e2e-artifacts/04-reports.png');
    if ($requireE2e) {
        $checks[] = ['E2E evidence', file_exists($e2eEvidencePath) ? 'PASS' : 'FAIL', $e2eEvidencePath];
    } else {
        $checks[] = ['E2E evidence', file_exists($e2eEvidencePath) ? 'PASS' : 'WARN', $e2eEvidencePath.' (optional)'];
    }

    $this->table(['Check', 'Result', 'Detail'], $checks);

    $hasFail = collect($checks)->contains(fn ($c) => $c[1] === 'FAIL');
    if ($hasFail) {
        $this->error('deployment-health-check: FAIL');
        return 1;
    }

    $this->info('deployment-health-check: PASS');
    return 0;
})->purpose('Run deployment readiness checks (DB, manifest, migrations, assignments, inventory integrity)');

Artisan::command('app:smoke-check {--seed-demo} {--require-e2e}', function () {
    if ($this->option('seed-demo')) {
        $this->call('demo:seed-pos');
    }

    $healthExit = $this->call('app:deployment-health-check', [
        '--require-e2e' => (bool) $this->option('require-e2e'),
    ]);
    if ($healthExit !== 0) {
        $this->error('smoke-check blocked by failed deployment-health-check.');
        return 1;
    }

    $auditExit = $this->call('app:pharmacy-assignment-audit');
    if ($auditExit !== 0) {
        $this->error('smoke-check failed due to unassigned users.');
        return 1;
    }

    $posSmokeExit = $this->call('pos:smoke');
    if ($posSmokeExit !== 0) {
        $this->error('smoke-check failed in pos:smoke.');
        return 1;
    }

    $routeExit = Artisan::call('route:list');
    if ($routeExit !== 0) {
        $this->error('smoke-check failed in route:list.');
        return 1;
    }

    $this->info('smoke-check: PASS');
    return 0;
})->purpose('Run full app smoke gate for deploy');

Artisan::command('app:install-lock {action=status} {--owner-email=} {--owner-password=} {--force}', function () {
    $action = strtolower((string) $this->argument('action'));
    $lockPath = storage_path('app/installed.lock');

    if ($action === 'status') {
        $locked = file_exists($lockPath);
        $this->line('installed_lock='.(int) $locked);
        $this->line('lock_path='.$lockPath);
        if ($locked) {
            $content = trim((string) @file_get_contents($lockPath));
            if ($content !== '') {
                $this->line('lock_meta='.$content);
            }
        }
        return 0;
    }

    if ($action === 'lock') {
        if (file_exists($lockPath)) {
            $this->info('Installer is already locked.');
            return 0;
        }

        File::ensureDirectoryExists(dirname($lockPath));
        File::put($lockPath, now()->toDateTimeString().'|manual-lock'.PHP_EOL);
        $this->info('Installer locked.');
        return 0;
    }

    if ($action === 'unlock') {
        if (! file_exists($lockPath)) {
            $this->info('Installer is already unlocked.');
            return 0;
        }

        if ((bool) $this->option('force') && app()->environment(['local', 'testing'])) {
            File::delete($lockPath);
            $this->warn('Installer unlocked with --force in local/testing environment.');
            return 0;
        }

        $email = trim((string) $this->option('owner-email'));
        $password = (string) $this->option('owner-password');
        if ($email === '' || $password === '') {
            $this->error('Unlock requires --owner-email and --owner-password (or --force in local/testing).');
            return 1;
        }

        try {
            $owner = User::query()
                ->where('email', $email)
                ->whereHas('roles', fn ($query) => $query->where('name', 'Owner'))
                ->first();
        } catch (Throwable $e) {
            $this->error('Failed to verify owner credentials: '.$e->getMessage());
            return 1;
        }

        if (! $owner || ! Hash::check($password, (string) $owner->password)) {
            $this->error('Invalid owner credentials for unlock.');
            return 1;
        }

        File::delete($lockPath);
        $this->warn('Installer unlocked after owner verification.');
        return 0;
    }

    $this->error("Unsupported action '{$action}'. Use: status|lock|unlock.");
    return 1;
})->purpose('Manage installer lock (status|lock|unlock) with owner-verified unlock');
