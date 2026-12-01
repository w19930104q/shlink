<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Tag\Entity;

use Cake\Chronos\Chronos;
use Shlinkio\Shlink\Common\Entity\AbstractEntity;

class TagRename extends AbstractEntity
{
    private(set) string $oldName;
    private(set) string $newName;
    private(set) Chronos $createdAt;

    private function __construct()
    {
        $this->createdAt = Chronos::now();
    }

    public static function forRename(string $oldName, string $newName): self
    {
        $instance = new self();
        $instance->oldName = $oldName;
        $instance->newName = $newName;

        return $instance;
    }
}
