<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\CLI\Command\ShortUrl;

use Cake\Chronos\Chronos;
use Shlinkio\Shlink\CLI\Command\Util\CommandUtils;
use Shlinkio\Shlink\Common\Util\DateRange;
use Shlinkio\Shlink\Core\Exception\ShortUrlNotFoundException;
use Shlinkio\Shlink\Core\ShortUrl\Model\ShortUrlIdentifier;
use Shlinkio\Shlink\Core\ShortUrl\ShortUrlVisitsDeleterInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

use function Shlinkio\Shlink\Common\buildDateRange;
use function Shlinkio\Shlink\Common\normalizeOptionalDate;
use function Shlinkio\Shlink\Core\dateRangeToHumanFriendly;
use function sprintf;

#[AsCommand(DeleteShortUrlVisitsCommand::NAME, 'Deletes visits from a short URL, optionally filtered by date range')]
class DeleteShortUrlVisitsCommand extends Command
{
    public const string NAME = 'short-url:visits-delete';

    public function __construct(private readonly ShortUrlVisitsDeleterInterface $deleter)
    {
        parent::__construct();
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The short code for the short URL which visits will be deleted')] string $shortCode,
        #[Option('The domain if the short code does not belong to the default one', shortcut: 'd')]
        string|null $domain = null,
        #[Option('Only delete visits created since this date, inclusively', shortcut: 's')]
        string|null $since = null,
        #[Option('Only delete visits created until this date, inclusively', shortcut: 'u')]
        string|null $until = null,
    ): int {
        $sinceDate = normalizeOptionalDate($since);
        $untilDate = normalizeOptionalDate($until);

        if ($sinceDate === null && $untilDate === null) {
            // No date filter: delete all visits (original behavior)
            $dateRange = null;
            $message = 'You are about to delete all visits for a short URL. This operation cannot be undone';
        } else {
            // Freeze the end boundary at "now" so visits created during cleanup are not affected
            $now = Chronos::now();
            if ($untilDate === null || $untilDate->gt($now)) {
                $untilDate = $now;
            }
            $dateRange = buildDateRange(startDate: $sinceDate, endDate: $untilDate);
            $message = sprintf(
                'You are about to delete visits for this short URL in date range %s. This operation cannot be undone',
                dateRangeToHumanFriendly($dateRange),
            );
        }

        $identifier = ShortUrlIdentifier::fromShortCodeAndDomain($shortCode, $domain);
        return CommandUtils::executeWithWarning(
            $message,
            $io,
            fn () => $this->deleteVisits($io, $identifier, $dateRange),
        );
    }

    private function deleteVisits(SymfonyStyle $io, ShortUrlIdentifier $identifier, DateRange|null $dateRange): int
    {
        try {
            $result = $this->deleter->deleteShortUrlVisits($identifier, dateRange: $dateRange);
            $io->success(sprintf('Successfully deleted %s visits', $result->affectedItems));

            return self::SUCCESS;
        } catch (ShortUrlNotFoundException) {
            $io->warning(sprintf('Short URL not found for "%s"', $identifier->__toString()));
            return self::INVALID;
        }
    }
}
