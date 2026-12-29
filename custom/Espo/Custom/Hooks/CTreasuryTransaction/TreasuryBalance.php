<?php

namespace Espo\Custom\Hooks\CTreasuryTransaction;

use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Hook\Hook\AfterRemove;
use Espo\Core\Hook\Hook\AfterSave;
use Espo\Custom\Tools\Treasury\BalanceService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * @implements AfterSave<Entity>
 * @implements AfterRemove<Entity>
 */
class TreasuryBalance implements AfterSave, AfterRemove
{
    private const ATTRIBUTES = [
        'treasuryRecordId',
        'transactionType',
        'amount',
        'amountCurrency',
        'status',
    ];

    public function __construct(private BalanceService $service) {}

    /**
     * @throws Forbidden
     */
    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        foreach (self::ATTRIBUTES as $attribute) {
            if ($entity->isNew() || $entity->isAttributeChanged($attribute)) {
                $this->service->recalculate(
                    [$entity->get('treasuryRecordId'), $entity->getFetched('treasuryRecordId')],
                    (bool) $options->get(BalanceService::OPTION_SKIP_CHECK)
                );

                return;
            }
        }
    }

    /**
     * @throws Forbidden
     */
    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        $this->service->recalculate(
            [$entity->get('treasuryRecordId')],
            (bool) $options->get(BalanceService::OPTION_SKIP_CHECK)
        );
    }
}
