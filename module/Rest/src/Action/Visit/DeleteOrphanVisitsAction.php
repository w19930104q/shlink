<?php

declare(strict_types=1);

namespace Shlinkio\Shlink\Rest\Action\Visit;

use Laminas\Diactoros\Response\JsonResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Shlinkio\Shlink\Core\Visit\VisitsDeleterInterface;
use Shlinkio\Shlink\Rest\Action\AbstractRestAction;
use Shlinkio\Shlink\Rest\Middleware\AuthenticationMiddleware;

use function Shlinkio\Shlink\Core\parseDateRangeFromQuery;

class DeleteOrphanVisitsAction extends AbstractRestAction
{
    protected const string ROUTE_PATH = '/visits/orphan';
    protected const array ROUTE_ALLOWED_METHODS = [self::METHOD_DELETE];

    public function __construct(private readonly VisitsDeleterInterface $visitsDeleter) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $apiKey = AuthenticationMiddleware::apiKeyFromRequest($request);
        $query = $request->getQueryParams();
        $dateRange = parseDateRangeFromQuery($query, 'since', 'until');

        $hasDateFilter = !empty($query['since'] ?? null) || !empty($query['until'] ?? null);
        $result = $this->visitsDeleter->deleteOrphanVisits(
            apiKey: $apiKey,
            dateRange: $hasDateFilter ? $dateRange : null,
        );

        return new JsonResponse($result->toArray('deletedVisits'));
    }
}
