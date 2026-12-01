<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Tag\Repository;

use Happyr\DoctrineSpecification\Repository\EntitySpecificationRepository;
use Shlinkio\Shlink\Core\Tag\Entity\TagRename;

/** @extends EntitySpecificationRepository<TagRename> */
class TagRenameRepository extends EntitySpecificationRepository implements TagRenameRepositoryInterface
{
    /**
     * @param string[] $tagNames
     * @return array<string, string> Maps old tag names to current (new) tag names,
     *                                fully resolved through rename chains.
     */
    public function resolveOldTagNames(array $tagNames): array
    {
        if (empty($tagNames)) {
            return [];
        }

        $allMappings = [];
        $toResolve = $tagNames;
        $maxDepth = 10;

        while (!empty($toResolve) && $maxDepth > 0) {
            $qb = $this->getEntityManager()->createQueryBuilder();
            $qb->select('tr.oldName', 'tr.newName')
                ->from(TagRename::class, 'tr')
                ->where($qb->expr()->in('tr.oldName', ':names'))
                ->setParameter('names', $toResolve);

            /** @var array{oldName: string, newName: string}[] $results */
            $results = $qb->getQuery()->getResult();

            if (empty($results)) {
                break;
            }

            $newNames = [];
            foreach ($results as $row) {
                if (!isset($allMappings[$row['oldName']])) {
                    $allMappings[$row['oldName']] = $row['newName'];
                    $newNames[] = $row['newName'];
                }
            }

            $toResolve = $newNames;
            $maxDepth--;
        }

        return $allMappings;
    }
}
