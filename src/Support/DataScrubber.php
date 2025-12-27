<?php

namespace RequestAtlas\Support;

class DataScrubber
{
    /**
     * @var array Keys that should be masked.
     */
    protected array $sensitiveKeys;

    public function __construct(array $sensitiveKeys = [])
    {
        $this->sensitiveKeys = $sensitiveKeys ?: config('atlas.scrubbing.parameters', []);
    }

    /**
     * Recursively scrub sensitive data from an array or string.
     */
    public function scrub(mixed $data): mixed
    {
        if (is_array($data)) {
            return $this->scrubArray($data);
        }

        if (is_string($data)) {
            return $this->scrubString($data);
        }

        return $data;
    }

    /**
     * Scrub an array recursively.
     */
    protected function scrubArray(array $array): array
    {
        foreach ($array as $key => $value) {
            if ($this->isSensitive($key)) {
                $array[$key] = '********';
            } elseif (is_array($value)) {
                $array[$key] = $this->scrubArray($value);
            }
        }

        return $array;
    }

    /**
     * Scrub a string (usually SQL bindings or headers).
     */
    protected function scrubString(string $string): string
    {
        // Simple heuristic: if a string contains sensitive keys followed by common separators, 
        // it might be a query string or header.
        // For now, we primarily rely on key-based scrubbing in arrays.
        return $string;
    }

    /**
     * Determine if a key is sensitive.
     */
    protected function isSensitive(string|int $key): bool
    {
        if (is_int($key)) {
            return false;
        }

        $key = strtolower($key);

        foreach ($this->sensitiveKeys as $sensitive) {
            if (str_contains($key, strtolower($sensitive))) {
                return true;
            }
        }

        return false;
    }
}
