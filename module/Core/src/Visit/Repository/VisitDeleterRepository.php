<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Visit\Repository;

use Happyr\DoctrineSpecification\Repository\EntitySpecificationRepository;
use Override;
use Shlinkio\Shlink\Common\Doctrine\Type\ChronosDateTimeType;
use Shlinkio\Shlink\Common\Util\DateRange;
use Shlinkio\Shlink\Core\ShortUrl\Entity\ShortUrl;
use Shlinkio\Shlink\Core\Visit\Entity\OrphanVisitsCount;
use Shlinkio\Shlink\Core\Visit\Entity\ShortUrlVisitsCount;
use Shlinkio\Shlink\Core\Visit\Entity\Visit;

/** @extends EntitySpecificationRepository<Visit> */
class VisitDeleterRepository extends EntitySpecificationRepository implements VisitDeleterRepositoryInterface
{
    #[Override]
    public function deleteShortUrlVisits(ShortUrl $shortUrl, DateRange|null $dateRange = null): int
    {
        return $this->getEntityManager()->wrapInTransaction(function () use ($shortUrl, $dateRange): int {
            $deletedVisits = $this->deleteVisitsByShortUrl($shortUrl, $dateRange);

            if ($dateRange === null) {
                // Full deletion: wipe all count records
                $this->deleteByShortUrl(ShortUrlVisitsCount::class, $shortUrl);
            } else {
                // Partial deletion: recalculate counts from remaining visits
                $this->recalculateShortUrlVisitsCounts($shortUrl);
            }

            return $deletedVisits;
        });
    }

    private function deleteVisitsByShortUrl(ShortUrl $shortUrl, DateRange|null $dateRange): int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $qb
            ->delete(Visit::class, 'v')
            ->where($qb->expr()->eq('v.shortUrl', ':shortUrl'))
            ->setParameter('shortUrl', $shortUrl);

        $this->applyDateRange($qb, $dateRange);

        return $qb->getQuery()->execute();
    }

    private function applyDateRange(\Doctrine\ORM\QueryBuilder $qb, DateRange|null $dateRange): void
    {
        if ($dateRange?->startDate !== null) {
            $qb
                ->andWhere($qb->expr()->gte('v.date', ':startDate'))
                ->setParameter('startDate', $dateRange->startDate, ChronosDateTimeType::CHRONOS_DATETIME);
        }
        if ($dateRange?->endDate !== null) {
            $qb
                ->andWhere($qb->expr()->lte('v.date', ':endDate'))
                ->setParameter('endDate', $dateRange->endDate, ChronosDateTimeType::CHRONOS_DATETIME);
        }
    }

    private function recalculateShortUrlVisitsCounts(ShortUrl $shortUrl): void
    {
        $em = $this->getEntityManager();

        // Delete existing count records for this short URL
        $em->createQueryBuilder()
            ->delete(ShortUrlVisitsCount::class, 'c')
            ->where('c.shortUrl = :shortUrl')
            ->setParameter('shortUrl', $shortUrl)
            ->getQuery()
            ->execute();

        // Recalculate counts grouped by potential_bot
        $qb = $em->createQueryBuilder();
        $qb
            ->select('v.potentialBot', 'COUNT(v.id) as cnt')
            ->from(Visit::class, 'v')
            ->where($qb->expr()->eq('v.shortUrl', ':shortUrl'))
            ->setParameter('shortUrl', $shortUrl)
            ->groupBy('v.potentialBot');

        $results = $qb->getQuery()->getResult();

        foreach ($results as $row) {
            $potentialBot = (bool) ($row['potentialBot'] ?? false);
            $totalCount = (int) ($row['cnt'] ?? 0);

            if ($totalCount === 0) {
                continue;
            }

            // Distribute counts across 100 slots
            $basePerSlot = intdiv($totalCount, 100);
            $remainder = $totalCount % 100;

            for ($slotId = 1; $slotId <= 100; $slotId++) {
                $slotCount = $basePerSlot + ($slotId <= $remainder ? 1 : 0);
                if ($slotCount > 0) {
                    $em->persist(new ShortUrlVisitsCount(
                        shortUrl: $shortUrl,
                        potentialBot: $potentialBot,
                        slotId: $slotId,
                        count: (string) $slotCount,
                    ));
                }
            }
        }

        $em->flush();
    }

    /**
     * @param class-string<Visit | ShortUrlVisitsCount> $entityName
     */
    private function deleteByShortUrl(string $entityName, ShortUrl $shortUrl): int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $qb
            ->delete($entityName, 'v')
            ->where($qb->expr()->eq('v.shortUrl', ':shortUrl'))
            ->setParameter('shortUrl', $shortUrl);

        return $qb->getQuery()->execute();
    }

    #[Override]
    public function deleteOrphanVisits(DateRange|null $dateRange = null): int
    {
        $em = $this->getEntityManager();
        return $em->wrapInTransaction(function () use ($em, $dateRange): int {
            if ($dateRange === null) {
                $em->createQueryBuilder()->delete(OrphanVisitsCount::class, 'v')->getQuery()->execute();
            }

            $qb = $em->createQueryBuilder();
            $qb->delete(Visit::class, 'v')
                ->where($qb->expr()->isNull('v.shortUrl'));

            $this->applyDateRange($qb, $dateRange);

            $deletedVisits = $qb->getQuery()->execute();

            if ($dateRange !== null) {
                $this->recalculateOrphanVisitsCounts();
            }

            return $deletedVisits;
        });
    }

    private function recalculateOrphanVisitsCounts(): void
    {
        $em = $this->getEntityManager();

        // Delete existing count records
        $em->createQueryBuilder()->delete(OrphanVisitsCount::class, 'c')->getQuery()->execute();

        // Recalculate counts grouped by potential_bot
        $qb = $em->createQueryBuilder();
        $qb
            ->select('v.potentialBot', 'COUNT(v.id) as cnt')
            ->from(Visit::class, 'v')
            ->where($qb->expr()->isNull('v.shortUrl'))
            ->groupBy('v.potentialBot');

        $results = $qb->getQuery()->getResult();

        foreach ($results as $row) {
            $potentialBot = (bool) ($row['potentialBot'] ?? false);
            $totalCount = (int) ($row['cnt'] ?? 0);

            if ($totalCount === 0) {
                continue;
            }

            $basePerSlot = intdiv($totalCount, 100);
            $remainder = $totalCount % 100;

            for ($slotId = 1; $slotId <= 100; $slotId++) {
                $slotCount = $basePerSlot + ($slotId <= $remainder ? 1 : 0);
                if ($slotCount > 0) {
                    $em->persist(new OrphanVisitsCount(
                        potentialBot: $potentialBot,
                        slotId: $slotId,
                        count: (string) $slotCount,
                    ));
                }
            }
        }

        $em->flush();
    }
}
