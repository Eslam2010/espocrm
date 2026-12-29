<?php

namespace Espo\Custom\Tools\Treasury;

use Espo\Core\Currency\Converter;
use Espo\Core\Exceptions\Error\Body;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Field\Currency;
use Espo\Core\Utils\Config;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Query\Part\Expression as Expr;

/**
 * Current balance = opening balance + approved incoming − approved outgoing transactions.
 */
class BalanceService
{
    /** Set when a transaction is saved or removed by the system rather than by a user. */
    public const OPTION_SYNC = 'treasurySync';
    /** Allows a balance to go below zero. Used when processing old records. */
    public const OPTION_SKIP_CHECK = 'treasurySkipCheck';

    private const STATUS_APPROVED = 'Approved';

    /**
     * 'Opening Balance' is omitted, as the opening balance is taken from the treasury itself.
     */
    private const SIGN_MAP = [
        'Income' => 1,
        'Transfer In' => 1,
        'Adjustment In' => 1,
        'Expense' => -1,
        'Transfer Out' => -1,
        'Adjustment Out' => -1,
    ];

    public function __construct(
        private EntityManager $entityManager,
        private Converter $converter,
        private Config $config,
    ) {}

    /**
     * Recalculate and store balances.
     *
     * @param (?string)[] $treasuryIds
     * @throws Forbidden If a balance is reduced below zero.
     */
    public function recalculate(array $treasuryIds, bool $skipCheck = false): void
    {
        $treasuryIds = array_unique(array_filter($treasuryIds));
        // The same locking order prevents deadlocks.
        sort($treasuryIds);

        $this->entityManager->getTransactionManager()->run(function () use ($treasuryIds, $skipCheck) {
            foreach ($treasuryIds as $id) {
                $this->recalculateOne($id, $skipCheck);
            }
        });
    }

    public function calculate(Entity $treasury): float
    {
        $currency = $this->getCurrency($treasury);

        return round((float) $treasury->get('balance') + $this->getMovement($treasury->getId(), $currency), 2);
    }

    public function getCurrency(Entity $treasury): string
    {
        return $treasury->get('balanceCurrency') ?? $this->config->get('defaultCurrency');
    }

    /**
     * @throws Forbidden
     */
    private function recalculateOne(string $id, bool $skipCheck): void
    {
        $treasury = $this->entityManager
            ->getRDBRepository('CTreasury')
            ->where(['id' => $id])
            ->forUpdate()
            ->findOne();

        if (!$treasury) {
            return;
        }

        $previous = (float) ($treasury->get('currentBalance') ?? $treasury->get('balance'));
        $current = $this->calculate($treasury);

        if (!$skipCheck && $current < 0 && $current < $previous) {
            throw Forbidden::createWithBody(
                'Insufficient treasury balance.',
                Body::create()->withMessageTranslation('insufficientBalance', 'CTreasury', [
                    'name' => (string) $treasury->get('name'),
                    'balance' => number_format($previous, 2),
                    'currency' => $this->getCurrency($treasury),
                ])
            );
        }

        // A direct update, so that the treasury is not marked as modified by a user.
        $query = $this->entityManager
            ->getQueryBuilder()
            ->update()
            ->in('CTreasury')
            ->set([
                'currentBalance' => $current,
                'currentBalanceCurrency' => $this->getCurrency($treasury),
            ])
            ->where(['id' => $id])
            ->build();

        $this->entityManager->getQueryExecutor()->execute($query);
    }

    private function getMovement(string $treasuryId, string $currency): float
    {
        $query = $this->entityManager
            ->getQueryBuilder()
            ->select()
            ->from('CTreasuryTransaction')
            ->select('transactionType', 'type')
            ->select('amountCurrency', 'currency')
            ->select(Expr::sum(Expr::column('amount')), 'total')
            ->where([
                'treasuryRecordId' => $treasuryId,
                'status' => self::STATUS_APPROVED,
                'transactionType' => array_keys(self::SIGN_MAP),
            ])
            ->group('transactionType')
            ->group('amountCurrency')
            ->build();

        $sum = 0.0;

        foreach ($this->entityManager->getQueryExecutor()->execute($query)->fetchAll() as $row) {
            $value = new Currency((float) $row['total'], $row['currency'] ?? $currency);

            if ($value->getCode() !== $currency) {
                $value = $this->converter->convert($value, $currency);
            }

            $sum += self::SIGN_MAP[$row['type']] * $value->getAmount();
        }

        return $sum;
    }
}
