<?php

namespace App\Services;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

class ReportService
{
    private const TOTAL_QUESTIONS = 16;

    private const DATE_FORMAT = 'd/m/Y H:i:s';

    protected string $studentId;

    protected int $reportType;

    protected Command $console;

    protected array $questions = [];

    protected array $students = [];

    protected array $responses = [];

    protected array $assessments = [];

    /**
     * __construct
     */
    public function __construct(string $studentId, int $reportType, Command $console)
    {
        $this->studentId = $studentId;
        $this->reportType = $reportType;
        $this->console = $console;
        $this->loadJsonData();
    }

    /**
     * Generate a report based on the selected report type.
     *
     * @throws Exception
     */
    public function generateReport(): void
    {
        match ($this->reportType) {
            1 => $this->generateDiagnosticReport(),
            2 => $this->generateProgressReport(),
            3 => $this->generateFeedbackReport(),
            default => throw new Exception('Unexpected match value'),
        };
    }

    /**
     * Load all JSON data files
     */
    private function loadJsonData(): void
    {
        try {
            $this->questions = json_decode(file_get_contents(base_path('data/questions.json')), true);
            $this->students = json_decode(file_get_contents(base_path('data/students.json')), true);
            $this->responses = json_decode(file_get_contents(base_path('data/student-responses.json')), true);
            $this->assessments = json_decode(file_get_contents(base_path('data/assessments.json')), true);
        } catch (Throwable $th) {
            $this->console->error('Error loading data: '.$th->getMessage());
            exit(1);
        }
    }

    /**
     * Retrieve the student record for the given student ID
     */
    private function getStudent(): ?array
    {
        return collect($this->students)->firstWhere('id', $this->studentId);
    }

    /**
     * Retrieve all responses submitted by the student.
     */
    private function getStudentResponses(): Collection
    {
        return collect($this->responses)
            ->where('student.id', $this->studentId)
            ->filter(fn ($response) => isset($response['responses']) &&
                count($response['responses']) === self::TOTAL_QUESTIONS
            )
            ->sortBy('completed')
            ->values();
    }

    /**
     * Get the full name of a student.
     */
    private function getStudentFullName(array $student): string
    {
        return "{$student['firstName']} {$student['lastName']}";
    }

    /**
     * Format a date into a user-friendly format.
     */
    private function formatDate(string $dateString, string $format = 'jS F Y h:i A'): string
    {
        return Carbon::createFromFormat(self::DATE_FORMAT, $dateString)->format($format);
    }

    /**
     * Generate the diagnostic report for the given student.
     */
    private function generateDiagnosticReport(): void
    {
        $student = $this->getStudent();
        $responses = $this->getStudentResponses();

        if (! $student || $responses->isEmpty()) {
            $this->console->error('No student or response data found.');

            return;
        }

        try {
            $latest = $responses->last();
            $studentName = $this->getStudentFullName($student);
            $completedDate = $this->formatDate($latest['completed']);
            $rawScore = $latest['results']['rawScore'];

            $this->console->info("\n{$studentName} recently completed Numeracy assessment on {$completedDate}");
            $this->console->line("He got {$rawScore} questions right out of ".self::TOTAL_QUESTIONS.". Details by strand given below:\n");

            $strandSummary = [];

            foreach ($latest['responses'] as $response) {
                $question = collect($this->questions)->firstWhere('id', $response['questionId']);
                if (! $question) {
                    continue;
                }

                $strand = $question['strand'];
                $correctOptionId = $question['config']['key'] ?? null;
                $isCorrect = ($response['response'] === $correctOptionId);

                if (! isset($strandSummary[$strand])) {
                    $strandSummary[$strand] = ['correct' => 0, 'total' => 0];
                }

                $strandSummary[$strand]['total']++;
                if ($isCorrect) {
                    $strandSummary[$strand]['correct']++;
                }
            }

            foreach ($strandSummary as $strand => $score) {
                $this->console->line("$strand: {$score['correct']} out of {$score['total']} correct");
            }

        } catch (\Throwable $e) {
            $this->console->error('Error generating diagnostic report: '.$e->getMessage());
        }
    }

    /**
     * Generate the progress report for the given student.
     */
    private function generateProgressReport(): void
    {
        $student = $this->getStudent();
        $responses = $this->getStudentResponses();

        if (! $student || $responses->isEmpty()) {
            $this->console->error('No student or response data found.');

            return;
        }

        try {
            $studentName = $this->getStudentFullName($student);
            $assessments = collect($this->assessments);
            $firstAssessment = $assessments->firstWhere('id', $responses->first()['assessmentId']);
            $assessmentName = $firstAssessment['name'];
            $count = $responses->count();

            $this->console->info("\n{$studentName} has completed {$assessmentName} assessment {$count} times in total. Date and raw score given below:\n");

            foreach ($responses as $response) {
                $date = $this->formatDate($response['assigned']);
                $rawScore = $response['results']['rawScore'] ?? 0;
                $this->console->line("Date: {$date}, Raw Score: {$rawScore} out of 16");
            }

            $oldest = $responses->first();
            $latest = $responses->last();

            $oldestScore = $oldest['results']['rawScore'] ?? 0;
            $latestScore = $latest['results']['rawScore'] ?? 0;
            $scoreDiff = $latestScore - $oldestScore;

            $this->console->line("\n{$studentName} got {$scoreDiff} more correct in the recent completed assessment than the oldest\n");
        } catch (\Throwable $e) {
            $this->console->error('Error generating progress report: '.$e->getMessage());
        }
    }

    /**
     * Generate the feedback report for the given student.
     */
    private function generateFeedbackReport(): void
    {
        $student = $this->getStudent();
        $responses = $this->getStudentResponses();

        if (! $student || $responses->isEmpty()) {
            $this->console->error('No student or response data found.');

            return;
        }

        try {
            $latest = $responses->last();
            $studentName = $this->getStudentFullName($student);
            $completedDate = $this->formatDate($latest['completed']);
            $correctCount = $latest['results']['rawScore'];
            $totalQuestions = count($latest['responses']);

            $this->console->info("\n{$studentName} recently completed Numeracy assessment on ".$completedDate);
            $this->console->line("He got {$correctCount} questions right out of {$totalQuestions}. Feedback for wrong answers given below\n");

            foreach ($latest['responses'] as $response) {
                $question = collect($this->questions)->firstWhere('id', $response['questionId']);

                if (! $question) {
                    $this->console->warn("Question not found for ID: {$response['questionId']}");

                    continue;
                }

                $correctOptionId = $question['config']['key'] ?? null;
                $isCorrect = ($response['response'] === $correctOptionId);

                if ($isCorrect) {
                    continue;
                }

                $option = collect($question['config']['options']);

                $studentSelectedOption = $option->firstWhere('id', $response['response']);
                $correctOption = $option->firstWhere('id', $correctOptionId);

                $questionText = $question['stem'] ?? 'N/A';
                $studentSelectedLabel = $studentSelectedOption['label'] ?? 'N/A';
                $studentSelectedValue = $studentSelectedOption['value'] ?? 'N/A';
                $correctLabel = $correctOption['label'] ?? 'N/A';
                $correctValue = $correctOption['value'] ?? 'N/A';
                $hint = $question['config']['hint'] ?? 'N/A';

                $this->console->line("\nQuestion: {$questionText}");
                $this->console->line("Your answer: {$studentSelectedLabel} with value {$studentSelectedValue}");
                $this->console->line("Right answer: {$correctLabel} with value {$correctValue}");
                $this->console->line("Hint: {$hint}");
            }
        } catch (\Throwable $e) {
            $this->console->error('Error generating feedback report: '.$e->getMessage());
        }
    }
}
