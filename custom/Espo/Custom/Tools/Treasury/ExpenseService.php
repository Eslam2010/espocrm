<?php

namespace Espo\Custom\Tools\Treasury;

use Espo\Core\Field\Date;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Keeps one approved 'Expense' transaction for every expense.
 */
class ExpenseService
{
    public function __construct(private EntityManager $entityManager) {}

    /**
     * @param array<string, mixed> $options Save options.
     */
    public function sync(Entity $expense, array $options = []): void
    {
        if (!$expense->get('treasuryId') || $expense->get('expenseCost') === null) {
            $this->remove($expense, $options);

            return;
        }

        $transaction = $this->find($expense) ??
            $this->entityManager->getNewEntity('CTreasuryTransaction');

        $transaction->setMultiple([
            'name' => $expense->get('name'),
            'transactionType' => 'Expense',
            'status' => 'Approved',
            'amount' => $expense->get('expenseCost'),
            'amountCurrency' => $expense->get('expenseCostCurrency'),
            'transactionDate' => $expense->get('expenseDate'),
            'treasuryRecordId' => $expense->get('treasuryId'),
            'relatedExpenseId' => $expense->getId(),
        ]);

        if (!$transaction->get('approvedAt')) {
            $transaction->set('approvedAt', Date::createToday()->toString());
        }

        $this->entityManager->saveEntity($transaction, [BalanceService::OPTION_SYNC => true] + $options);
    }

    /**
     * @param array<string, mixed> $options Remove options.
     */
    public function remove(Entity $expense, array $options = []): void
    {
        $transaction = $this->find($expense);

        if ($transaction) {
            $this->entityManager->removeEntity($transaction, [BalanceService::OPTION_SYNC => true] + $options);
        }
    }

    private function find(Entity $expense): ?Entity
    {
        return $this->entityManager
            ->getRDBRepository('CTreasuryTransaction')
            ->where(['relatedExpenseId' => $expense->getId()])
            ->order('createdAt')
            ->findOne();
    }
}
