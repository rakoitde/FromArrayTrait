<?php

namespace Rakoitde\FromArray;

use ReflectionClass;
use ReflectionProperty;
use ReflectionMethod;
use InvalidArgumentException;
use ReflectionUnionType;
use Throwable;
use ReflectionType;
use Rakoitde\FromArray\Mappers\MapperInterface;
use Rakoitde\FromArray\Mappers\DateTimeMapper;

trait FromArrayTrait
{
    public static function fromArray(array $data): static
    {
        $obj = new static();
        $ref = new ReflectionClass($obj);

        foreach ($data as $key => $value) {

            $mapped = self::resolveMapping($ref, $key);

            if (!$mapped) {
                continue; // ignore unknown errors
            }

            [$target, $mapper] = $mapped;

            // Attribute Mapper (class)
            if ($mapper && class_exists($mapper)) {
                $value = self::applyAttributeMapper($mapper, $value, $key);
            }
            // Registry Mapper (string)
            elseif ($mapper) {
                $value = self::applyCustomMapper($mapper, $value, $key);
            }

            // Property
            if ($target instanceof ReflectionProperty) {

                if (!$target->isPublic()) {

                    // setter is mandatory for non-public properties
                    if ($ref->hasMethod('set' . ucfirst($target->getName()))) {
                        self::callSetter($obj, $ref, $target->getName(), $value);
                    }

                    continue;
                }

                if ($target->hasType()) {
                    $value = self::castValue($value, $target->getType(), $key);
                }

                $obj->{$target->getName()} = $value;
                continue;
            }

            // Setter
            if ($target instanceof ReflectionMethod) {
                $params = $target->getParameters();

                if (count($params) === 1 && $params[0]->hasType()) {
                    $value = self::castValue($value, $params[0]->getType(), $key);
                }

                $target->invoke($obj, $value);
            }
        }

        return $obj;
    }

    /* ------------------ Mapping ------------------ */

    private static function resolveMapping(
        ReflectionClass $ref,
        string $inputKey,
    ): ?array {

        // Attributes first (Property + Setter)
        foreach ($ref->getProperties() as $prop) {
            foreach ($prop->getAttributes(MapFrom::class) as $attr) {
                $map = $attr->newInstance();

                if ($map->key === $inputKey) {
                    return [$prop, $map->mapper];
                }
            }
        }

        foreach ($ref->getMethods() as $method) {
            foreach ($method->getAttributes(MapFrom::class) as $attr) {
                $map = $attr->newInstance();
                if ($map->key === $inputKey) {
                    return [$method, $map->mapper];
                }
            }
        }

        // snake_case to camelCase
        $camel = self::snakeToCamel($inputKey);

        if ($ref->hasProperty($camel)) {
            return [$ref->getProperty($camel), null];
        }

        $setter = 'set' . ucfirst($camel);
        if ($ref->hasMethod($setter)) {
            return [$ref->getMethod($setter), null];
        }

        return null;
    }

    /* ------------------ Custom Mapper ------------------ */

    protected static function customMappers(): array
    {
        return [
            'DateTimeMapper' => new DateTimeMapper(), // default
        ];
    }

    private static function applyCustomMapper(
        string $mapper,
        mixed $value,
        string $key,
    ): mixed {
        $mappers = static::customMappers();

        if (!isset($mappers[$mapper])) {
            throw new InvalidArgumentException(
                "Unknown mapper '$mapper' for '$key'",
            );
        }

        $handler = $mappers[$mapper];

        if ($handler instanceof MapperInterface) {
            return $handler->map($value, $key);
        }

        if (is_callable($handler)) {
            return $handler($value, $key);
        }

        throw new InvalidArgumentException(
            "Invalid mapper definition for '$mapper'",
        );
    }

    private static function applyAttributeMapper(
        string $mapperClass,
        mixed $value,
        string $key,
    ): mixed {

        if (!is_subclass_of($mapperClass, MapperInterface::class)) {
            throw new InvalidArgumentException(
                "Mapper '$mapperClass' must implement MapperInterface",
            );
        }

        return (new $mapperClass())->map($value, $key);
    }

    /* ------------------ Helpers ------------------ */

    private static function callSetter(
        object $obj,
        ReflectionClass $ref,
        string $property,
        mixed $value,
    ): void {
        $setter = 'set' . ucfirst($property);

        if (!$ref->hasMethod($setter)) {
            return;
        }

        $method = $ref->getMethod($setter);
        $params = $method->getParameters();

        if (count($params) === 1 && $params[0]->hasType()) {
            $value = self::castValue(
                $value,
                $params[0]->getType(),
                $property,
            );
        }

        $method->invoke($obj, $value);
    }

    private static function snakeToCamel(string $value): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $value))));
    }

    private static function castValue(
        mixed $value,
        ReflectionType $type,
        string $name,
    ): mixed {

        if ($value === null && $type->allowsNull()) {
            return null;
        }

        if ($type instanceof ReflectionUnionType) {

            foreach ($type->getTypes() as $subType) {
                if (str_replace('integer', 'int', gettype($value)) == $subType->getName()) {
                    try {
                        return self::castValue($value, $subType, $name);
                    } catch (Throwable) {
                    }
                }
            }

            throw new InvalidArgumentException(
                "Property '$name' does not match any union type",
            );
        }

        /** @var ReflectionNamedType $type */
        $typeName = $type->getName();

        if (is_object($value) && !$value instanceof $typeName) {
            throw new InvalidArgumentException(
                "Property '$name' expects $typeName, object given",
            );
        }

        return match ($typeName) {
            'int' => is_numeric($value)
                ? (int) $value
                : throw new InvalidArgumentException(
                    "Property '$name' expects int",
                ),

            'float' => is_numeric($value)
                ? (float) $value
                : throw new InvalidArgumentException(
                    "Property '$name' expects float",
                ),

            'bool' => is_bool($value) || is_scalar($value)
                ? filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                    ?? throw new InvalidArgumentException(
                        "Property '$name' expects bool",
                    )
                : throw new InvalidArgumentException(
                    "Property '$name' expects bool",
                ),

            'string' => is_scalar($value)
                ? (string) $value
                : throw new InvalidArgumentException(
                    "Property '$name' expects string",
                ),

            'array' => is_array($value)
                ? $value
                : throw new InvalidArgumentException(
                    "Property '$name' expects array",
                ),

            default => $value instanceof $typeName
                ? $value
                : throw new InvalidArgumentException(
                    "Property '$name' expects $typeName",
                ),
        };

    }
}
