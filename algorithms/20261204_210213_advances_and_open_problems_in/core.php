<?php
declare(strict_types=1);

/**
 * Interface for a simple numeric model.
 */
interface ModelInterface
{
    /** @return array<int, float> */
    public function getParameters(): array;

    /** @param array<int, float> $params */
    public function setParameters(array $params): void;
}

/**
 * Concrete implementation of ModelInterface.
 */
final class Model implements ModelInterface
{
    /** @var array<int, float> */
    private array $parameters;

    /**
     * @param array<int, float> $parameters
     */
    public function __construct(array $parameters)
    {
        $this->parameters = $parameters;
    }

    /** @return array<int, float> */
    public function getParameters(): array
    {
        // Return a copy to preserve immutability.
        return $this->parameters;
    }

    /**
     * @param array<int, float> $params
     */
    public function setParameters(array $params): void
    {
        $this->parameters = $params;
    }

    /**
     * Produce a deep clone of the model.
     *
     * @return Model
     */
    public function copy(): Model
    {
        return new Model($this->parameters);
    }
}

/**
 * Represents a federated client.
 *
 * For demonstration, each client possesses a deterministic local delta
 * (the direction of its gradient) and a sample count that determines its weight.
 */
final class Client
{
    private int $numSamples;
    /** @var array<int, float> */
    private array $localDelta;

    /**
     * @param int $numSamples Number of data points owned by the client (weight).
     * @param array<int, float> $localDelta Deterministic gradient-like vector.
     */
    public function __construct(int $numSamples, array $localDelta)
    {
        if ($numSamples < 0) {
            throw new InvalidArgumentException('Number of samples must be non‑negative.');
        }
        $this->numSamples = $numSamples;
        $this->localDelta = $localDelta;
    }

    public function getNumSamples(): int
    {
        return $this->numSamples;
    }

    /**
     * Perform a local update using a simplified SGD rule:
     *   w_new = w_global - lr * epochs * delta
     *
     * @param Model $globalModel The model received from the server.
     * @param int $localEpochs Number of local epochs (must be >= 1).
     * @param float $learningRate Positive learning rate.
     *
     * @return Model Updated local model.
     */
    public function localUpdate(Model $globalModel, int $localEpochs, float $learningRate): Model
    {
        if ($localEpochs < 1) {
            throw new InvalidArgumentException('Local epochs must be at least 1.');
        }
        if ($learningRate <= 0.0) {
            throw new InvalidArgumentException('Learning rate must be positive.');
        }

        $globalParams = $globalModel->getParameters();
        $updated = [];

        foreach ($globalParams as $idx => $value) {
            $delta = $this->localDelta[$idx] ?? 0.0;
            $updated[$idx] = $value - $learningRate * $localEpochs * $delta;
        }

        $localModel = $globalModel->copy();
        $localModel->setParameters($updated);
        return $localModel;
    }
}

/**
 * Central server orchestrating Federated Averaging (FedAvg).
 */
final class Server
{
    private Model $globalModel;
    /** @var Client[] */
    private array $clients;

    /**
     * @param Model $initialModel Starting global model.
     * @param Client[] $clients Array of participating clients.
     */
    public function __construct(Model $initialModel, array $clients)
    {
        $this->globalModel = $initialModel->copy();
        $this->clients = $clients;
    }

    /**
     * Execute one communication round of FedAvg.
     *
     * @param int $localEpochs Number of local epochs each client runs.
     * @param float $learningRate Learning rate used by clients.
     */
    public function runRound(int $localEpochs, float $learningRate): void
    {
        $clientModels = [];
        $totalSamples = 0;

        foreach ($this->clients as $client) {
            $samples = $client->getNumSamples();
            $totalSamples += $samples;

            // Clients with zero samples contribute nothing; skip computation.
            if ($samples === 0) {
                continue;
            }

            $clientModels[] = [
                'samples' => $samples,
                'model'   => $client->localUpdate($this->globalModel, $localEpochs, $learningRate),
            ];
        }

        // Guard against division by zero (no participating samples).
        if ($totalSamples === 0) {
            return;
        }

        // Weighted average of client models.
        $aggregated = [];
        foreach ($clientModels as $entry) {
            $weight = $entry['samples'] / $totalSamples;
            $params = $entry['model']->getParameters();

            foreach ($params as $idx => $value) {
                $aggregated[$idx] = ($aggregated[$idx] ?? 0.0) + $weight * $value;
            }
        }

        $this->globalModel->setParameters($aggregated);
    }

    public function getGlobalModel(): Model
    {
        return $this->globalModel->copy();
    }
}
