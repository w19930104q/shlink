<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Core\Visit\Repository;

use Shlinkio\Shlink\Common\Util\DateRange;
use Shlinkio\Shlink\Core\ShortUrl\Entity\ShortUrl;

interface VisitDeleterRepositoryInterface
{
    public function deleteShortUrlVisits(ShortUrl $shortUrl, DateRange|null $dateRange = null): int;

    public function deleteOrphanVisits(DateRange|null $dateRange = null): int;
}
