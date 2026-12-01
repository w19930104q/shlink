<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Tag;

interface TagNameResolverInterface
{
    /**
     * @param string[] $tagNames
     * @return string[] Resolved tag names (old names replaced with current names)
     */
    public function resolveTags(array $tagNames): array;
}
