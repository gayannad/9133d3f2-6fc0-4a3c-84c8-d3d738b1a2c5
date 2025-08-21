<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class GenerateReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate student reports (Diagnostic, Progress, or Feedback).';

    /**
     * Execute the console command.
     *
     * @throws \Exception
     */
    public function handle()
    {
        // Prompt for input
        $this->info('Please enter the following');

        // Ask for Student ID
        $studentId = $this->ask('Student ID');

        // Report type options
        $options = [
            1 => 'Diagnostic',
            2 => 'Progress',
            3 => 'Feedback',
        ];

        $reportType = $this->choice(
            'Report to generate (1 for Diagnostic, 2 for Progress, 3 for Feedback)',
            $options,
            1
        );

        $selectedReportType = array_search($reportType, $options, true);

        $reportService = new ReportService($studentId, $selectedReportType, $this);

        $reportService->generateReport();
    }
}
