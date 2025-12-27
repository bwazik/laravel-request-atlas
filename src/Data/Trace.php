<?php

namespace RequestAtlas\Data;

class Trace
{
    /**
     * @var string Unique UUID for the request trace.
     */
    public string $id;

    /**
     * @var string HTTP method (GET, POST, etc.).
     */
    public string $method;

    /**
     * @var string Request URI.
     */
    public string $uri;

    /**
     * @var float Absolute timestamp when the request started (microtime).
     */
    public float $startTime;

    /**
     * @var float|null Absolute timestamp when the request ended.
     */
    public ?float $endTime = null;

    /**
     * @var int|null HTTP Status code.
     */
    public ?int $status = null;

    /**
     * @var float|null Total duration in milliseconds.
     */
    public ?float $duration = null;

    /**
     * @var int|null Peak memory usage in bytes.
     */
    public ?int $memoryPeak = null;

    /**
     * @var bool Whether this trace has potential N+1 queries.
     */
    public bool $has_n_plus_one = false;

    /**
     * @var array<string, mixed> Metadata (headers, user info, etc.).
     */
    public array $meta = [];

    /**
     * @var array<Node> List of execution nodes.
     */
    public array $nodes = [];

    private function __construct(string $id, string $method, string $uri, float $startTime)
    {
        $this->id = $id;
        $this->method = $method;
        $this->uri = $uri;
        $this->startTime = $startTime;
    }

    public static function start(string $id, string $method, string $uri, float $startTime): self
    {
        return new self($id, $method, $uri, $startTime);
    }

    public function finish(float $endTime, int $status, int $memoryPeak): void
    {
        $this->endTime = $endTime;
        $this->status = $status;
        $this->memoryPeak = $memoryPeak;
        
        // Calculate duration in milliseconds
        $this->duration = ($endTime - $this->startTime) * 1000;
    }

    public function setMeta(string $key, mixed $value): void
    {
        $this->meta[$key] = $value;
    }

    public function addNode(Node $node): void
    {
        $this->nodes[] = $node;
    }
}
