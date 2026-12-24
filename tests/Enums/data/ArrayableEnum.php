<?php

declare(strict_types=1);

namespace Php\Support\Tests\Enums\data;

use Php\Support\Interfaces\Arrayable;

/**
 * @implements Arrayable<string, string>
 */
enum ArrayableEnum: string implements Arrayable
{
    case Draft = 'draft';

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'id'    => $this->value,
            'label' => 'A draft',
        ];
    }
}
