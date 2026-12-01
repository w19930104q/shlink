<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Rest\Action\ShortUrl;

use Laminas\Diactoros\Response\JsonResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Shlinkio\Shlink\Core\ShortUrl\Model\ShortUrlIdentifier;
use Shlinkio\Shlink\Core\ShortUrl\ShortUrlVisitsDeleterInterface;
use Shlinkio\Shlink\Rest\Action\AbstractRestAction;
use Shlinkio\Shlink\Rest\Middleware\AuthenticationMiddleware;

use function Shlinkio\Shlink\Core\parseDateRangeFromQuery;

class DeleteShortUrlVisitsAction extends AbstractRestAction
{
    protected const string ROUTE_PATH = '/short-urls/{shortCode}/visits';
    protected const array ROUTE_ALLOWED_METHODS = [self::METHOD_DELETE];

    public function __construct(private readonly ShortUrlVisitsDeleterInterface $deleter) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $identifier = ShortUrlIdentifier::fromApiRequest($request);
        $apiKey = AuthenticationMiddleware::apiKeyFromRequest($request);
        $query = $request->getQueryParams();
        $dateRange = parseDateRangeFromQuery($query, 'since', 'until');

        $hasDateFilter = !empty($query['since'] ?? null) || !empty($query['until'] ?? null);
        $result = $this->deleter->deleteShortUrlVisits(
            identifier: $identifier,
            apiKey: $apiKey,
            dateRange: $hasDateFilter ? $dateRange : null,
        );

        return new JsonResponse($result->toArray('deletedVisits'));
    }
}
