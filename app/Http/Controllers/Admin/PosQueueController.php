<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosCheckoutQueue;
use App\Services\PosQueueService;
use App\Support\CurrentPharmacy;

class PosQueueController extends Controller
{
    public function index()
    {
        return view('admin.pos-queue.index', [
            'rows' => PosCheckoutQueue::query()
                ->with('sale')
                ->orderByRaw("FIELD(status, 'pending', 'failed', 'processing', 'processed')")
                ->orderByDesc('created_at')
                ->limit(300)
                ->get(),
        ]);
    }

    public function replayOne(PosCheckoutQueue $queue, PosQueueService $service)
    {
        $service->replayOne($queue);
        return redirect()->route('admin.pos-queue.index')->with('status', "Queue #{$queue->id} replay attempted.");
    }

    public function replayAll(PosQueueService $service)
    {
        $processed = $service->replayPending(200, app(CurrentPharmacy::class)->id());
        return redirect()->route('admin.pos-queue.index')->with('status', "Replay complete. Processed {$processed} queued sales.");
    }
}
