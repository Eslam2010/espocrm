<?php

namespace Espo\Custom\Hooks\CTreasuryTransaction;

use Espo\Core\Exceptions\Error\Body;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Hook\Hook\BeforeRemove;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Custom\Tools\Treasury\BalanceService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Transactions of expenses are managed by the system. Prevents deducting the same expense twice.
 *
 * @implements BeforeSave<Entity>
 * @implements BeforeRemove<Entity>
 */
class ProtectExpense implements BeforeSave, BeforeRemove
{
    private const ATTRIBUTES = [
        'relatedExpenseId',
        'treasuryRecordId',
        'transactionType',
        'transactionDate',
        'amount',
        'amountCurrency',
        'status',
    ];

    /**
     * @throws Forbidden
     */
    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if (
            $options->get(BalanceService::OPTION_SYNC) ||
            !$entity->get('relatedExpenseId') && !$entity->getFetched('relatedExpenseId')
        ) {
            return;
        }

        foreach (self::ATTRIBUTES as $attribute) {
            if ($entity->isNew() || $entity->isAttributeChanged($attribute)) {
                throw $this->createException();
            }
        }
    }

    /**
     * @throws Forbidden
     */
    public function beforeRemove(Entity $entity, RemoveOptions $options): void
    {
        if (!$options->get(BalanceService::OPTION_SYNC) && $entity->get('relatedExpenseId')) {
            throw $this->createException();
        }
    }

    private function createException(): Forbidden
    {
        return Forbidden::createWithBody(
            'Transaction is managed by its expense.',
            Body::create()->withMessageTranslation('managedByExpense', 'CTreasuryTransaction')
        );
    }
}
