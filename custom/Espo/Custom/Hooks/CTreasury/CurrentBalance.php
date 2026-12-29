<?php

namespace Espo\Custom\Hooks\CTreasury;

use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Custom\Tools\Treasury\BalanceService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Applies the opening balance to the current balance.
 *
 * @implements BeforeSave<Entity>
 */
class CurrentBalance implements BeforeSave
{
    public function __construct(private BalanceService $service) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if (
            !$entity->isNew() &&
            !$entity->isAttributeChanged('balance') &&
            !$entity->isAttributeChanged('balanceCurrency')
        ) {
            return;
        }

        $entity->set('currentBalance', $this->service->calculate($entity));
        $entity->set('currentBalanceCurrency', $this->service->getCurrency($entity));
    }
}
