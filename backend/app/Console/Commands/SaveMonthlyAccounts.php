<?php

namespace App\Console\Commands;

use App\Support\AccountsReport;
use App\Support\Telegram;
use Illuminate\Console\Command;

class SaveMonthlyAccounts extends Command
{
    protected $signature = 'reports:monthly {--month=} {--year=} {--all : Save every past month}';

    protected $description = 'Save accounts PDFs: last month, any missing older month, and the all-time one (storage/app/backups/reports)';

    public function handle(): int
    {
        try {
            $result = $this->saveReports();
        } catch (\Throwable $e) {
            report($e);
            Telegram::notifyOwners("❌ মাসিক হিসাবের PDF সেভ হয়নি।\n❌ Monthly accounts PDF was NOT saved.\n" . mb_substr($e->getMessage(), 0, 300));
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return $result;
    }

    private function saveReports(): int
    {
        if ($this->option('all')) {
            $this->info('Saved ' . AccountsReport::saveAll() . ' monthly PDF file(s).');

            return self::SUCCESS;
        }

        $last  = now()->subMonthNoOverflow();
        $month = (int) ($this->option('month') ?: $last->month);
        $year  = (int) ($this->option('year') ?: $last->year);

        $path = AccountsReport::save($month, $year);
        $this->info('Saved ' . $path);

        // Any older month that has no PDF yet (first run creates the whole history)
        $filled = AccountsReport::saveAll(false);
        $this->info("Created {$filled} missing monthly PDF file(s).");

        // Yearly PDFs (this year so far, last year, and any year without a PDF)
        $this->info('Saved ' . AccountsReport::saveYears(false) . ' yearly PDF file(s).');

        // Always refresh the all-time PDF
        $this->info('Saved ' . AccountsReport::saveAllTime());

        // Make sure the files really exist before telling anyone it worked
        $dir = AccountsReport::directory();
        foreach ([AccountsReport::fileName($month, $year), AccountsReport::ALL_TIME_FILE] as $name) {
            if (!is_file($dir . '/' . $name) || filesize($dir . '/' . $name) === 0) {
                throw new \RuntimeException("File missing or empty: {$name}");
            }
        }

        $label = \Carbon\Carbon::create($year, $month, 1)->format('F Y');
        Telegram::notifyOwners("✅ {$label} এর হিসাবের PDF সেভ হয়েছে (মাসিক, বার্ষিক, all-time)।\n✅ {$label} accounts PDFs saved (month, year, all-time).");

        // Also send the PDFs themselves (month, year, all-time) so they sit in the chat
        $files = array_values(array_filter([
            $dir . '/' . AccountsReport::fileName($month, $year),
            $dir . '/' . AccountsReport::yearFileName($year),
            $dir . '/' . AccountsReport::ALL_TIME_FILE,
        ], 'is_file'));
        Telegram::notifyOwnersFiles($files, "📄 {$label}");

        return self::SUCCESS;
    }
}
