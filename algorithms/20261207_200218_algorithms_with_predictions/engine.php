<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * LinearRegressionPredictor implements ordinary least squares linear regression.
 *
 * Time Complexity:
 *   - addSample: O(1)
 *   - train: O(n) where n = number of samples
 *   - predict: O(1)
 *
 * Space Complexity:
 *   - O(n) to store samples (can be reduced to O(1) by accumulating sums, but kept for clarity).
 */
final class LinearRegressionPredictor implements Predictor
{
    /** @var Sample[] */
    private array $samples = [];

    /** @var bool */
    private bool $trained = false;

    /** @var float */
    private float $slope = 0.0;

    /** @var float */
    private float $intercept = 0.0;

    public function addSample(float $x, float $y): void
    {
        $this->samples[] = new Sample($x, $y);
        $this->trained = false; // Invalidate previous training
    }

    public function train(): void
    {
        $n = count($this->samples);
        if ($n < 2) {
            throw new RuntimeException('At least two samples are required for linear regression.');
        }

        $sumX = 0.0;
        $sumY = 0.0;
        $sumXY = 0.0;
        $sumX2 = 0.0;

        foreach ($this->samples as $sample) {
            $sumX  += $sample->x;
            $sumY  += $sample->y;
            $sumXY += $sample->x * $sample->y;
            $sumX2 += $sample->x * $sample->x;
        }

        $denominator = $n * $sumX2 - $sumX * $sumX;

        // Guard against division by zero (all x identical). In that case, slope = 0.
        if (abs($denominator) < 1e-12) {
            $this->slope = 0.0;
            $this->intercept = $sumY / $n; // Mean of y
        } else {
            $this->slope = ($n * $sumXY - $sumX * $sumY) / $denominator;
            $this->intercept = ($sumY - $this->slope * $sumX) / $n;
        }

        $this->trained = true;
    }

    public function predict(float $x): float
    {
        if (!$this->trained) {
            throw new RuntimeException('Model has not been trained.');
        }
        return $this->slope * $x + $this->intercept;
    }

    // Accessors for testing/inspection (not part of the interface)
    public function getSlope(): float
    {
        return $this->slope;
    }

    public function getIntercept(): float
    {
        return $this->intercept;
    }
}
?>
