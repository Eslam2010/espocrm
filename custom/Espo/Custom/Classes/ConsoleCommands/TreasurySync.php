<?php

namespace Espo\Custom\Classes\ConsoleCommands;

use Espo\Core\Console\Command;
use Espo\Core\Console\Command\Params;
use Espo\Core\Console\IO;
use Espo\Custom\Tools\Treasury\BalanceService;
use Espo\Custom\Tools\Treasury\ExpenseService;
use Espo\ORM\EntityManager;

/**
 * Creates or corrects transactions of existing expenses and recalculates balances.
 *
 *     php command.php treasury-sync           Preview, nothing is stored.
 *     php command.php treasury-sync --apply   Store changes.
 */
class TreasurySync implements Command
{
    public function __construct(
        private EntityManager $entityManager,
        private ExpenseService $expenseService,
        private BalanceService $balanceService,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $transactionManager = $this->entityManager->getTransactionManager();

        $transactionManager->start();

        try {
            $before = $this->getBalances();

            foreach ($this->entityManager->getRDBRepository('CExpense')->order('expenseNumber')->find() as $expense) {
                $this->expenseService->sync($expense, [BalanceService::OPTION_SKIP_CHECK => true]);
            }

            $this->balanceService->recalculate(array_keys($before), true);

            foreach ($this->getBalances() as $id => [$name, $opening, $current]) {
                $io->writeLine("$name: opening $opening, current " . ($before[$id][2] ?? 'empty') . " -> $current");
            }
        } catch (\Throwable $e) {
            $transactionManager->rollback();

            throw $e;
        }

        if ($params->hasFlag('apply')) {
            $transactionManager->commit();
            $io->writeLine('Saved.');

            return;
        }

        $transactionManager->rollback();
        $io->writeLine('Preview only. Run with --apply to save.');
    }

    /**
     * @return array<string, array{string, ?float, ?float}>
     */
    private function getBalances(): array
    {
        $map = [];

        foreach ($this->entityManager->getRDBRepository('CTreasury')->find() as $treasury) {
            $map[$treasury->getId()] = [
                $treasury->get('name'),
                $treasury->get('balance'),
                $treasury->get('currentBalance'),
            ];
        }

        return $map;
    }
}
