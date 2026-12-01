<?php

namespace App\Services\Gradebook;

/**
 * The Uganda Primary Leaving Examination (PLE) grading structure.
 *
 * Each subject gets a grade with an aggregate from 1 to 9. The four subjects
 * (English, Mathematics, Science, Social Studies and Religious Education) add
 * up to an aggregate from 4 to 36, which decides the division.
 */
class UgandaPleGrading
{
    public const SCALE_NAME = 'Uganda PLE (D1-F9)';

    public const SUBJECT_COUNT = 4;

    /**
     * Grade labels with the lowest percentage that earns them and their aggregate.
     *
     * @var list<array{label: string, minimum: int, aggregate: int}>
     */
    private const GRADES = [
        ['label' => 'D1', 'minimum' => 90, 'aggregate' => 1],
        ['label' => 'D2', 'minimum' => 80, 'aggregate' => 2],
        ['label' => 'C3', 'minimum' => 70, 'aggregate' => 3],
        ['label' => 'C4', 'minimum' => 60, 'aggregate' => 4],
        ['label' => 'C5', 'minimum' => 55, 'aggregate' => 5],
        ['label' => 'C6', 'minimum' => 50, 'aggregate' => 6],
        ['label' => 'P7', 'minimum' => 45, 'aggregate' => 7],
        ['label' => 'P8', 'minimum' => 40, 'aggregate' => 8],
        ['label' => 'F9', 'minimum' => 0, 'aggregate' => 9],
    ];

    /**
     * Get the options to create a grading scale from, best grade first.
     *
     * @return list<array{id: null, label: string, points: string}>
     */
    public function scaleOptions(): array
    {
        return array_map(fn (array $grade): array => [
            'id' => null,
            'label' => $grade['label'],
            'points' => (string) $grade['minimum'],
        ], self::GRADES);
    }

    /**
     * Get the grade a percentage earns.
     */
    public function gradeForPercentage(float $percentage): string
    {
        foreach (self::GRADES as $grade) {
            if ($percentage >= $grade['minimum']) {
                return $grade['label'];
            }
        }

        return 'F9';
    }

    /**
     * Get the aggregate (1 to 9) of a grade label, or null when it is not a PLE grade.
     */
    public function aggregateForGrade(string $label): ?int
    {
        foreach (self::GRADES as $grade) {
            if (strcasecmp($grade['label'], trim($label)) === 0) {
                return $grade['aggregate'];
            }
        }

        return null;
    }

    /**
     * Get the division for the grades of the four PLE subjects.
     *
     * Division X means a subject has no grade, and U means the aggregate is above 34.
     *
     * @param  list<string|null>  $subjectGrades
     */
    public function divisionForGrades(array $subjectGrades): string
    {
        $aggregates = array_map(
            fn (?string $label): ?int => $label === null ? null : $this->aggregateForGrade($label),
            $subjectGrades,
        );

        if (count($aggregates) !== self::SUBJECT_COUNT || in_array(null, $aggregates, true)) {
            return 'X';
        }

        return $this->divisionForAggregate(array_sum($aggregates));
    }

    /**
     * Get the division for a total aggregate of four subjects.
     */
    public function divisionForAggregate(int $aggregate): string
    {
        return match (true) {
            $aggregate < 4 => 'X',
            $aggregate <= 12 => 'Division 1',
            $aggregate <= 23 => 'Division 2',
            $aggregate <= 29 => 'Division 3',
            $aggregate <= 34 => 'Division 4',
            $aggregate <= 36 => 'U',
            default => 'X',
        };
    }
}
