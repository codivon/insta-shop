<?php

namespace Livewire\Features\SupportReactiveProps;

use function Livewire\on;
use function Livewire\after;
use function Livewire\trigger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\ComponentHook;

class SupportReactiveProps extends ComponentHook
{
    public static $pendingChildParams = [];

    public static $pendingUpdates = [];

    static function provide()
    {
        on('flush-state', function () {
            static::$pendingChildParams = [];
            static::$pendingUpdates = [];
        });

        on('mount.stub', function ($tag, $id, $params, $parent, $key) {
            static::$pendingChildParams[$id] = $params;
        });

        // Fire updating*/updated* hooks after all hooks have hydrated
        // Values are already set in BaseReactive::hydrate() so lifecycle hooks see fresh data
        after('hydrate', function ($component) {
            $id = $component->getId();
            $updates = static::$pendingUpdates[$id] ?? [];
            unset(static::$pendingUpdates[$id]);

            foreach ($updates as $update) {
                ['property' => $property, 'oldValue' => $oldValue, 'value' => $value, 'setValue' => $setValue] = $update;

                // Temporarily restore old value so updating* hooks see the previous state
                $setValue($oldValue);

                // Trigger updating* hooks (they see the old value via $this->property)
                $finish = trigger('update', $component, $property, $value);

                // Restore the new value for updated* hooks
                $setValue($value);

                // Trigger updated* hooks (they see the new value)
                $finish();
            }
        });
    }

    static function hashValue(mixed $value): ?string
    {
        if ($value instanceof Model) {
            $class = $value::class;

            $morphMap = Relation::morphMap();

            $alias = in_array($class, $morphMap)
                ? array_search($class, $morphMap, true)
                : $class;

            $payload = json_encode([
                'class' => $alias,
                'key' => $value->getKey(),
                'attributes' => $value->getAttributes(),
            ]);

            return $payload === false ? null : (string) crc32($payload);
        }

        $json = json_encode($value);

        return $json === false ? null : (string) crc32($json);
    }

    static function hashesMatch(mixed $left, mixed $right): bool
    {
        $leftHash = static::hashValue($left);
        $rightHash = static::hashValue($right);

        if ($leftHash === null || $rightHash === null) {
            return false;
        }

        return $leftHash === $rightHash;
    }

    static function shouldSkipUpdate($snapshot, $calls): bool
    {
        $id = $snapshot['memo']['id'] ?? null;
        $reactiveProps = $snapshot['memo']['props'] ?? [];

        // Only applies to components with #[Reactive] properties...
        if (empty($reactiveProps)) return false;

        // Only if parent already rendered and stored pending params...
        if (! isset(static::$pendingChildParams[$id])) return false;

        // Don't skip if component also has wire:model bindings...
        if (! empty($snapshot['memo']['bindings'] ?? [])) return false;

        // Don't skip if there are real method calls (not just $commit)...
        foreach ($calls as $call) {
            if (($call['method'] ?? '') !== '$commit') return false;
        }

        $pendingParams = static::$pendingChildParams[$id];

        foreach ($reactiveProps as $propName) {
            $currentValue = $snapshot['data'][$propName] ?? null;
            $newValue = $pendingParams[$propName] ?? null;

            if (! static::valuesMatch($currentValue, $newValue)) {
                return false;
            }
        }

        return true;
    }

    public static function valuesMatch($snapshotValue, $pendingValue): bool
    {
        if ($pendingValue instanceof Model) {
            return static::modelMatchesSnapshot($snapshotValue, $pendingValue);
        }

        $snapshotJson = json_encode($snapshotValue);
        $pendingJson = json_encode($pendingValue);

        // If either side can't be encoded (NAN, INF, recursive refs, etc.),
        // bail out and treat them as different so we don't accidentally skip.
        if ($snapshotJson === false || $pendingJson === false) return false;

        return crc32($snapshotJson) === crc32($pendingJson);
    }

    protected static function modelMatchesSnapshot($snapshotValue, Model $model): bool
    {
        // Dehydrated model format: [null, {class: '...', key: ..., s: 'mdl'}]
        if (! is_array($snapshotValue)) return false;

        $meta = $snapshotValue[1] ?? [];

        if (($meta['s'] ?? null) !== 'mdl') return false;

        $snapshotClass = $meta['class'] ?? null;

        // Class may be stored under either the FQCN or the morph alias...
        if ($snapshotClass !== get_class($model) && $snapshotClass !== $model->getMorphClass()) {
            return false;
        }

        if (($meta['key'] ?? null) != $model->getKey()) return false;

        // Catch all the ways the parent could have mutated the model this request:
        // local attribute changes (isDirty), saves (wasChanged), and creates (wasRecentlyCreated).
        if ($model->isDirty()) return false;
        if ($model->wasChanged()) return false;
        if ($model->wasRecentlyCreated) return false;

        return true;
    }

    static function hasPassedInProps($id) {
        return isset(static::$pendingChildParams[$id]);
    }

    static function getPassedInProp($id, $name, $component = null) {
        $params = static::$pendingChildParams[$id] ?? [];

        $value = $params[$name] ?? null;

        return static::coerceNullToDeclaredType($component, $name, $value);
    }

    /**
     * ROOT HARDENING (insta-shop v0.46.0) — the "Cannot assign null to
     * property App\Livewire\..." 500-class.
     *
     * Reactive re-hydration resolves a missing parent param to NULL
     * (`$params[$name] ?? null`). Assigning that NULL to a property declared
     * as a NON-NULLABLE builtin type (`string`/`int`/`float`/`bool`) throws
     * a TypeError → HTTP 500, reported from seller/customer panels
     * («واریز به کیف پول» / «درخواست برداشت» modal re-hydration; v0.45.0
     * patched the 5 reported components to ?string — this makes the whole
     * BUG CLASS impossible at the source).
     *
     * When the incoming value is null and the target property declares a
     * non-nullable builtin type, coerce null to that type's zero-value
     * ('' / 0 / 0.0 / false). Nullable, object-typed and unknown props are
     * returned UNCHANGED — null is legal there, never coerced. Reflections
     * are cached per class@property in a static array (hydration is hot).
     */
    public static array $declaredTypeCache = [];

    protected static function coerceNullToDeclaredType($component, string $name, $value)
    {
        if ($value !== null || $component === null) {
            return $value;
        }

        $cacheKey = $component::class.'@'.$name;

        if (! array_key_exists($cacheKey, static::$declaredTypeCache)) {
            $type = null;

            try {
                $type = (new \ReflectionProperty($component, $name))->getType();
            } catch (\Throwable) {
                $type = null; // dynamic/virtual property — nothing to reflect
            }

            static::$declaredTypeCache[$cacheKey] = $type;
        }

        $type = static::$declaredTypeCache[$cacheKey];

        if ($type === null || $type->allowsNull()) {
            return $value; // no declared type, or null is legal — untouched
        }

        if ($type instanceof \ReflectionNamedType) {
            if (! $type->isBuiltin()) {
                return $value; // class-typed — no zero-value to coerce to
            }

            return match ($type->getName()) {
                'string' => '',
                'int' => 0,
                'float' => 0.0,
                'bool' => false,
                default => $value,
            };
        }

        if ($type instanceof \ReflectionUnionType) {
            $types = $type->getTypes();

            // coerce only all-builtin unions (string|int …) — pick the first
            // declared builtin's zero-value; anything object-typed bails out
            foreach ($types as $inner) {
                if (! $inner instanceof \ReflectionNamedType || ! $inner->isBuiltin()) {
                    return $value;
                }
            }

            return match ($types[0]->getName()) {
                'string' => '',
                'int' => 0,
                'float' => 0.0,
                'bool' => false,
                default => $value,
            };
        }

        return $value; // intersection types etc. — untouched
    }

    static function queueUpdate($id, $property, $oldValue, $value, $setValue) {
        static::$pendingUpdates[$id][] = [
            'property' => $property,
            'oldValue' => $oldValue,
            'value' => $value,
            'setValue' => $setValue,
        ];
    }
}
