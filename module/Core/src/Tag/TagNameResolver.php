<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Tag;

use Shlinkio\Shlink\Core\Tag\Repository\TagRenameRepositoryInterface;

readonly class TagNameResolver implements TagNameResolverInterface
{
    public function __construct(private TagRenameRepositoryInterface $renameRepo)
    {
    }

    /**
     * @param string[] $tagNames
     * @return string[] Resolved tag names (old names replaced with current names)
     */
    public function resolveTags(array $tagNames): array
    {
        if (empty($tagNames)) {
            return [];
        }

        $allMappings = $this->renameRepo->resolveOldTagNames($tagNames);

        $resolved = [];
        foreach ($tagNames as $name) {
            $current = $name;
            while (isset($allMappings[$current])) {
                $current = $allMappings[$current];
            }
            $resolved[] = $current;
        }

        return $resolved;
    }
}
