<?php

namespace App\Console\Commands;

use App\Mail\TargetDateReminderMail;
use App\Models\RiskTreatment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class NotifyRiskDueDates extends Command
{
    protected $signature = 'risk:notify-due-dates {--lead-days=3}';

    protected $description = 'Email responsible users for risk treatment actions that are overdue or approaching their target date.';

    public function handle(): int
    {
        $leadDays = (int) $this->option('lead-days');

        // Runs outside an authenticated session, so CompanyScope doesn't filter by
        // tenant here — this intentionally spans every company in one daily run.
        $treatments = RiskTreatment::with(['risk', 'responsible'])
            ->whereIn('status', ['Open', 'In Progress'])
            ->whereNotNull('target_date')
            ->whereNotNull('responsible_id')
            ->where('target_date', '<=', now()->addDays($leadDays))
            ->get()
            // Risk Management isn't open to clients yet, so don't email links they can't use.
            ->filter(fn (RiskTreatment $treatment) => $treatment->responsible?->email && $treatment->responsible->can('risk-access'));

        foreach ($treatments as $treatment) {

            Mail::to($treatment->responsible->email)->send(
                new TargetDateReminderMail($treatment, $treatment->isOverdue())
            );
        }

        $this->info("Sent {$treatments->count()} due-date reminder(s).");

        return self::SUCCESS;
    }
}
