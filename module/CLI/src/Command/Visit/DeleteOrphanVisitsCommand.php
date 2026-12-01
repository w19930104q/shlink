<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\CLI\Command\Visit;

use Cake\Chronos\Chronos;
use Shlinkio\Shlink\CLI\Command\Util\CommandUtils;
use Shlinkio\Shlink\Common\Util\DateRange;
use Shlinkio\Shlink\Core\Visit\VisitsDeleterInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

use function Shlinkio\Shlink\Common\buildDateRange;
use function Shlinkio\Shlink\Common\normalizeOptionalDate;
use function Shlinkio\Shlink\Core\dateRangeToHumanFriendly;
use function sprintf;

#[AsCommand(DeleteOrphanVisitsCommand::NAME, 'Deletes orphan visits, optionally filtered by date range')]
class DeleteOrphanVisitsCommand extends Command
{
    public const string NAME = 'visit:orphan-delete';

    public function __construct(private readonly VisitsDeleterInterface $deleter)
    {
        parent::__construct();
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Only delete visits created since this date, inclusively', shortcut: 's')]
        string|null $since = null,
        #[Option('Only delete visits created until this date, inclusively', shortcut: 'u')]
        string|null $until = null,
    ): int {
        $sinceDate = normalizeOptionalDate($since);
        $untilDate = normalizeOptionalDate($until);

        if ($sinceDate === null && $untilDate === null) {
            // No date filter: delete all orphan visits (original behavior)
            $dateRange = null;
            $message = 'You are about to delete all orphan visits. This operation cannot be undone';
        } else {
            // Freeze the end boundary at "now" so visits created during cleanup are not affected
            $now = Chronos::now();
            if ($untilDate === null || $untilDate->gt($now)) {
                $untilDate = $now;
            }
            $dateRange = buildDateRange(startDate: $sinceDate, endDate: $untilDate);
            $message = sprintf(
                'You are about to delete orphan visits in date range %s. This operation cannot be undone',
                dateRangeToHumanFriendly($dateRange),
            );
        }

        return CommandUtils::executeWithWarning(
            $message,
            $io,
            fn () => $this->deleteVisits($io, $dateRange),
        );
    }

    private function deleteVisits(SymfonyStyle $io, DateRange|null $dateRange): int
    {
        $result = $this->deleter->deleteOrphanVisits(dateRange: $dateRange);
        $io->success(sprintf('Successfully deleted %s visits', $result->affectedItems));

        return self::SUCCESS;
    }
}
