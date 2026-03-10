<?php

namespace App\Console\Commands;

use App\Models\InternalNotification;
use App\Models\Pharmacy;
use App\Services\RefillReminderService;
use Illuminate\Console\Command;

class SendRefillReminders extends Command
{
    protected $signature = 'pharmacy:send-refill-reminders
                            {--window=7 : Number of days ahead to look for upcoming refills}';

    protected $description = 'Identify patients due for medication refills and create in-app notifications.';

    public function handle(RefillReminderService $service): int
    {
        $windowDays = (int) $this->option('window');
        $totalReminders = 0;

        $pharmacies = Pharmacy::all();

        foreach ($pharmacies as $pharmacy) {
            $reminders = $service->getPatientsNeedingRefills($pharmacy->id, $windowDays);

            foreach ($reminders as $reminder) {
                $title = "Refill Reminder: {$reminder->patient_name} — {$reminder->medicine_name}";

                // Avoid duplicate notifications for the same patient+medicine within 7 days
                $exists = InternalNotification::query()
                    ->where('pharmacy_id', $pharmacy->id)
                    ->where('title', $title)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->exists();

                if ($exists) {
                    continue;
                }

                $daysText = $reminder->daysUntilRefill <= 0
                    ? 'overdue'
                    : "due in {$reminder->daysUntilRefill} day(s)";

                InternalNotification::create([
                    'pharmacy_id' => $pharmacy->id,
                    'title' => $title,
                    'message' => "{$reminder->medicine_name} refill is {$daysText}. Last dispensed: {$reminder->lastDispensedDate}, Qty: {$reminder->quantityDispensed}.",
                    'severity' => $reminder->daysUntilRefill <= 0 ? 'critical' : 'info',
                ]);

                $totalReminders++;
            }
        }

        $this->info("Created {$totalReminders} refill reminder(s) across {$pharmacies->count()} pharmacy(ies).");

        return self::SUCCESS;
    }
}
