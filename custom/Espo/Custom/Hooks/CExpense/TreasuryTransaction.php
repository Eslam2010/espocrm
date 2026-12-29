<?php

namespace Espo\Custom\Hooks\CExpense;

use Espo\Core\Hook\Hook\AfterRemove;
use Espo\Core\Hook\Hook\AfterSave;
use Espo\Custom\Tools\Treasury\ExpenseService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * @implements AfterSave<Entity>
 * @implements AfterRemove<Entity>
 */
class TreasuryTransaction implements AfterSave, AfterRemove
{
    private const ATTRIBUTES = [
        'name',
        'expenseCost',
        'expenseCostCurrency',
        'expenseDate',
        'treasuryId',
    ];

    public function __construct(private ExpenseService $service) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        foreach (self::ATTRIBUTES as $attribute) {
            if ($entity->isNew() || $entity->isAttributeChanged($attribute)) {
                $this->service->sync($entity);

                return;
            }
        }
    }

    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        $this->service->remove($entity);
    }
}
