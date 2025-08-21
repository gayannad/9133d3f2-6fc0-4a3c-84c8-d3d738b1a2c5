<?php

namespace Tests\Feature;

use Tests\TestCase;

class GenerateReportTest extends TestCase
{
    /**
     * Test that a diagnostic report is generated successfully for a valid student.
     */
    public function test_generates_diagnostic_report_for_valid_student(): void
    {
        $this->artisan('generate-report')
            ->expectsQuestion('Student ID', 'student1')
            ->expectsChoice(
                'Report to generate (1 for Diagnostic, 2 for Progress, 3 for Feedback)',
                'Diagnostic',
                ['1' => 'Diagnostic', '2' => 'Progress', '3' => 'Feedback']
            )
            ->expectsOutputToContain('recently completed Numeracy assessment')
            ->assertExitCode(0);
    }

    /**
     * Test that all report types (Diagnostic, Progress, Feedback) are generated successfully for a valid student.
     */
    public function test_generates_all_report_types_for_valid_student(): void
    {
        $studentId = 'student1';
        $questionPrompt = 'Student ID';
        $choicePrompt = 'Report to generate (1 for Diagnostic, 2 for Progress, 3 for Feedback)';
        $reportOptions = [
            '1' => 'Diagnostic',
            '2' => 'Progress',
            '3' => 'Feedback',
        ];

        $expectedOutput = [
            'Diagnostic' => 'recently completed Numeracy assessment',
            'Progress' => 'completed Numeracy assessment',
            'Feedback' => 'Feedback for wrong answers given below',
        ];

        foreach ($reportOptions as $key => $label) {
            $this->artisan('generate-report')
                ->expectsQuestion($questionPrompt, $studentId)
                ->expectsChoice($choicePrompt, $label, $reportOptions)
                ->expectsOutputToContain($expectedOutput[$label])
                ->assertExitCode(0);
        }
    }
}
