<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Visit;

use Override;
use Shlinkio\Shlink\Common\Util\DateRange;
use Shlinkio\Shlink\Core\Model\BulkDeleteResult;
use Shlinkio\Shlink\Core\Visit\Repository\VisitDeleterRepositoryInterface;
use Shlinkio\Shlink\Rest\ApiKey\Role;
use Shlinkio\Shlink\Rest\Entity\ApiKey;

readonly class VisitsDeleter implements VisitsDeleterInterface
{
    public function __construct(private VisitDeleterRepositoryInterface $repository) {}

    #[Override]
    public function deleteOrphanVisits(ApiKey|null $apiKey = null, DateRange|null $dateRange = null): BulkDeleteResult
    {
        $affectedItems = $apiKey?->hasRole(Role::NO_ORPHAN_VISITS) ? 0 : $this->repository->deleteOrphanVisits($dateRange);
        return new BulkDeleteResult($affectedItems);
    }
}
