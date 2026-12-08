<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;

final readonly class AiStructuredOutput
{
    private const TYPES = ['string', 'number', 'integer', 'boolean', 'array', 'object', 'null'];

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $required
     */
    public function __construct(
        public array $properties,
        public array $required = [],
        public bool $allowAdditionalProperties = false,
    ) {
        if ($properties === [] || array_is_list($properties)) {
            throw new InvalidArgumentException('Structured output must declare named properties.');
        }

        foreach ($properties as $name => $schema) {
            if (! is_string($name) || preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{0,63}\z/', $name) !== 1 || ! is_array($schema)) {
                throw new InvalidArgumentException('Structured output property definitions are invalid.');
            }

            $this->validateSchema($schema);
        }

        $this->validateRequired($required, $properties);
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => $this->properties,
            'required' => $this->required,
            'additionalProperties' => $this->allowAdditionalProperties,
        ];
    }

    /** @param array<string, mixed> $schema */
    private function validateSchema(array $schema): void
    {
        $allowedKeys = ['type', 'properties', 'required', 'additionalProperties', 'items', 'enum', 'minimum', 'maximum', 'minItems', 'maxItems', 'description'];
        if (array_diff(array_keys($schema), $allowedKeys) !== []) {
            throw new InvalidArgumentException('Structured output contains an unsupported schema constraint.');
        }

        $types = $schema['type'] ?? null;
        if (is_string($types)) {
            $types = [$types];
        }
        if (! is_array($types) || ! array_is_list($types) || $types === []
            || array_filter($types, static fn (mixed $type): bool => ! is_string($type)) !== []
            || count(array_unique($types)) !== count($types)
            || array_diff($types, self::TYPES) !== []
            || $types === ['null']
            || (count($types) > 1 && (count($types) !== 2 || ! in_array('null', $types, true)))) {
            throw new InvalidArgumentException('Structured output uses an unsupported schema type.');
        }

        if (isset($schema['description']) && ! is_string($schema['description'])) {
            throw new InvalidArgumentException('Structured output descriptions must be strings.');
        }

        $primaryType = current(array_values(array_filter($types, static fn (string $type): bool => $type !== 'null'))) ?: 'null';
        if (array_key_exists('minimum', $schema) || array_key_exists('maximum', $schema)) {
            if (! in_array($primaryType, ['number', 'integer'], true)) {
                throw new InvalidArgumentException('Numeric bounds require a number or integer schema.');
            }
            foreach (['minimum', 'maximum'] as $bound) {
                if (array_key_exists($bound, $schema) && ((! is_int($schema[$bound]) && ! is_float($schema[$bound])) || ! is_finite((float) $schema[$bound]))) {
                    throw new InvalidArgumentException('Numeric bounds must be finite numbers.');
                }
            }
            if (isset($schema['minimum'], $schema['maximum']) && $schema['minimum'] > $schema['maximum']) {
                throw new InvalidArgumentException('Numeric minimum cannot exceed maximum.');
            }
        }

        if (array_key_exists('minItems', $schema) || array_key_exists('maxItems', $schema)) {
            if ($primaryType !== 'array') {
                throw new InvalidArgumentException('Item bounds require an array schema.');
            }
            foreach (['minItems', 'maxItems'] as $bound) {
                if (array_key_exists($bound, $schema) && (! is_int($schema[$bound]) || $schema[$bound] < 0)) {
                    throw new InvalidArgumentException('Array item bounds must be non-negative integers.');
                }
            }
            if (isset($schema['minItems'], $schema['maxItems']) && $schema['minItems'] > $schema['maxItems']) {
                throw new InvalidArgumentException('Array minimum item count cannot exceed maximum.');
            }
        }

        if ($primaryType === 'object') {
            $properties = $schema['properties'] ?? null;
            if (! is_array($properties) || array_is_list($properties) || $properties === []) {
                throw new InvalidArgumentException('Structured output objects must declare named properties.');
            }
            foreach ($properties as $name => $propertySchema) {
                if (! is_string($name) || preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{0,63}\z/', $name) !== 1 || ! is_array($propertySchema)) {
                    throw new InvalidArgumentException('Structured output object properties are invalid.');
                }
                $this->validateSchema($propertySchema);
            }
            $required = $schema['required'] ?? [];
            if (! is_array($required)) {
                throw new InvalidArgumentException('Structured output object required properties are invalid.');
            }
            $this->validateRequired($required, $properties);
            if (isset($schema['additionalProperties']) && ! is_bool($schema['additionalProperties'])) {
                throw new InvalidArgumentException('additionalProperties must be a boolean.');
            }
        } elseif (array_key_exists('properties', $schema) || array_key_exists('required', $schema) || array_key_exists('additionalProperties', $schema)) {
            throw new InvalidArgumentException('Object constraints require an object schema.');
        }

        if ($primaryType === 'array') {
            if (! is_array($schema['items'] ?? null)) {
                throw new InvalidArgumentException('Structured output arrays must declare an item schema.');
            }
            $this->validateSchema($schema['items']);
        } elseif (array_key_exists('items', $schema)) {
            throw new InvalidArgumentException('Item schemas require an array schema.');
        }

        if (isset($schema['enum'])) {
            if (! is_array($schema['enum']) || ! array_is_list($schema['enum']) || $schema['enum'] === []) {
                throw new InvalidArgumentException('Structured output enum values must be a non-empty list.');
            }
            foreach ($schema['enum'] as $enumValue) {
                if ((! is_scalar($enumValue) && $enumValue !== null) || ! $this->matchesAnyType($enumValue, $types)) {
                    throw new InvalidArgumentException('Structured output enum values must match the declared type.');
                }
            }
        }
    }

    /** @param array<mixed> $required
     * @param  array<string, mixed>  $properties
     */
    private function validateRequired(array $required, array $properties): void
    {
        if (! array_is_list($required)) {
            throw new InvalidArgumentException('Structured output required properties must be a list.');
        }
        foreach ($required as $name) {
            if (! is_string($name) || ! array_key_exists($name, $properties)) {
                throw new InvalidArgumentException('Structured output required properties must be declared.');
            }
        }
    }

    /** @param list<string> $types */
    private function matchesAnyType(mixed $value, array $types): bool
    {
        foreach ($types as $type) {
            if (match ($type) {
                'string' => is_string($value),
                'number' => is_int($value) || is_float($value),
                'integer' => is_int($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                'object' => is_array($value) && ! array_is_list($value),
                'null' => $value === null,
                default => false,
            }) {
                return true;
            }
        }

        return false;
    }
}
