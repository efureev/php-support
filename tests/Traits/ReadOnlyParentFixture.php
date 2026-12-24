<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\ReadOnlyProperties;

class ReadOnlyParentFixture
{
    use ReadOnlyProperties;

    private string $title = 'parent';

    public function heading(): string
    {
        return $this->title;
    }

    protected function readOnlyProperties(): array
    {
        return [
            'title',
            'hidden',
        ];
    }
}
