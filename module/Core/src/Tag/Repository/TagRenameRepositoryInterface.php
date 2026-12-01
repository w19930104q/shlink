<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Tag\Repository;

interface TagRenameRepositoryInterface
{
    /**
     * @param string[] $tagNames
     * @return array<string, string> Maps old tag names to current (new) tag names
     */
    public function resolveOldTagNames(array $tagNames): array;
}
