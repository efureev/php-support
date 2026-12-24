<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\UseConfigurableStorage;

abstract class ConfigurableStorageParentFixture
{
    use UseConfigurableStorage;

    private string $title;

    public function rename(string $title): void
    {
        $this->title = $title;
    }

    public function title(): string
    {
        return $this->title;
    }
}
