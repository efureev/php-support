<?php

declare(strict_types=1);

namespace Php\Support\Traits;

use Php\Support\Func;

/**
 * Trait TraitInitializer
 */
trait TraitInitializer
{
    use TraitBooter {
        bootTraits as parentBootTraits;
        bootIfNotBooted as parentBootIfNotBooted;
    }

    /**
     * The array of trait initializers that will be called on each new instance.
     *
     * @var array<class-string, string[]>
     */
    protected static array $traitInitializers = [];

    protected static function bootTraits(): array
    {
        $class = static::class;

        $traits       = static::parentBootTraits();
        $initializers = [];

        foreach ($traits as $trait) {
            $method = 'initialize' . Func::classBasename($trait);

            if (method_exists($class, $method)) {
                $initializers[$method] = $method;
            }
        }

        static::$traitInitializers[$class] = array_values($initializers);

        return $traits;
    }

    /**
     * Initialize any initializable traits on the model.
     *
     * @return void
     */
    protected function initializeTraits(): void
    {
        foreach (static::$traitInitializers[static::class] ?? [] as $method) {
            $this->{$method}();
        }
    }

    protected function bootIfNotBooted(): void
    {
        $this->parentBootIfNotBooted();

        $this->initializeTraits();
    }
}
