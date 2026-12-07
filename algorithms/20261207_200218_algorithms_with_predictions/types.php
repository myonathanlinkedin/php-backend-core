<?php
declare(strict_types=1);

/**
 * Interface for a generic predictor that can be trained on (x, y) samples
 * and later used to predict y for a new x.
 */
interface Predictor
{
    /**
     * Add a training sample.
     *
     * @param float $x Independent variable.
     * @param float $y Dependent variable.
     */
    public function addSample(float $x, float $y): void;

    /**
     * Train the model using all added samples.
     *
     * @throws RuntimeException If training cannot be performed (e.g., insufficient data).
     */
    public function train(): void;

    /**
     * Predict the dependent variable for a given independent variable.
     *
     * @param float $x Independent variable.
     * @return float Predicted value.
     *
     * @throws RuntimeException If the model has not been trained.
     */
    public function predict(float $x): float;
}

/**
 * Simple data holder for a training sample.
 */
final class Sample
{
    public float $x;
    public float $y;

    public function __construct(float $x, float $y)
    {
        $this->x = $x;
        $this->y = $y;
    }
}
?>
