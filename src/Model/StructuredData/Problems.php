<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use FeWeDev\Base\Variables;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;

/**
 * The problems of the structured data of the products found by the last check, per product and store view.
 */
class Problems
{
    /** The table of the problems. */
    public const TABLE = 'infrangible_catalogseo_problem';

    /** The flag with the time of the last check of all products. */
    public const FLAG_CHECKED_AT = 'infrangible_catalogseo_structured_data_checked_at';

    /**
     * @param ResourceConnection $resourceConnection
     * @param FlagManager $flagManager
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected FlagManager $flagManager,
        protected Variables $variables
    ) {
    }

    /**
     * Replaces the problems of the product in the store view.
     *
     * @param int $productId
     * @param int $storeId
     * @param string $sku
     * @param string $name
     * @param array $problems
     *
     * @phpstan-param list<array{code: string, feature: string, severity: string}> $problems
     *
     * @return void
     */
    public function save(int $productId, int $storeId, string $sku, string $name, array $problems): void
    {
        $this->delete($productId, $storeId);

        if (count($problems) === 0) {
            return;
        }

        $this->resourceConnection->getConnection()->insertMultiple(
            $this->resourceConnection->getTableName(self::TABLE),
            array_map(
                static fn(array $problem): array => [
                    'product_id' => $productId,
                    'store_id'   => $storeId,
                    'sku'        => mb_substr($sku, 0, 64),
                    'name'       => mb_substr($name, 0, 255),
                    'code'       => $problem[ 'code' ],
                    'feature'    => $problem[ 'feature' ],
                    'severity'   => $problem[ 'severity' ]
                ],
                $problems
            )
        );
    }

    /**
     * Deletes the problems of the product, or of all products, in the store view, or in all store views.
     *
     * @param int|null $productId null for all products
     * @param int|null $storeId null for all store views
     *
     * @return void
     */
    public function delete(?int $productId, ?int $storeId): void
    {
        $where = [];

        if ($productId !== null) {
            $where[ 'product_id = ?' ] = $productId;
        }

        if ($storeId !== null) {
            $where[ 'store_id = ?' ] = $storeId;
        }

        $this->resourceConnection->getConnection()->delete(
            $this->resourceConnection->getTableName(self::TABLE),
            $where
        );
    }

    /**
     * Returns the problems ordered by product and store view, the critical problems of a product first.
     *
     * @return list<array{product_id: int, store_id: int, sku: string, name: string, code: string, feature: string,
     *     severity: string}>
     */
    public function getRows(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::TABLE))
            ->order(['name ASC', 'product_id ASC', 'store_id ASC', 'severity ASC', 'code ASC']);

        $rows = [];

        foreach ($connection->fetchAll($select) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'product_id' => $this->variables->intValue($row[ 'product_id' ] ?? 0),
                'store_id'   => $this->variables->intValue($row[ 'store_id' ] ?? 0),
                'sku'        => $this->variables->stringValueOrDefault($row[ 'sku' ] ?? ''),
                'name'       => $this->variables->stringValueOrDefault($row[ 'name' ] ?? ''),
                'code'       => $this->variables->stringValueOrDefault($row[ 'code' ] ?? ''),
                'feature'    => $this->variables->stringValueOrDefault($row[ 'feature' ] ?? ''),
                'severity'   => $this->variables->stringValueOrDefault($row[ 'severity' ] ?? '')
            ];
        }

        return $rows;
    }

    /**
     * Returns the number of products with critical problems and with warnings only.
     *
     * @return array{critical: int, warning: int}
     */
    public function getProductCounts(): array
    {
        $connection = $this->resourceConnection->getConnection();

        // the most severe problem per product: "critical" comes before "warning"
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName(self::TABLE),
                ['product_id', 'severity' => 'MIN(severity)']
            )
            ->group('product_id');

        $counts = [Validator::SEVERITY_CRITICAL => 0, Validator::SEVERITY_WARNING => 0];

        foreach ($connection->fetchPairs($select) as $severity) {
            if ($severity === Validator::SEVERITY_CRITICAL || $severity === Validator::SEVERITY_WARNING) {
                $counts[ $severity ]++;
            }
        }

        return $counts;
    }

    /**
     * Notes the time of the check of all products.
     *
     * @param int $time
     *
     * @return void
     */
    public function setCheckedAt(int $time): void
    {
        $this->flagManager->saveFlag(self::FLAG_CHECKED_AT, $time);
    }

    /**
     * Returns the time of the last check of all products.
     *
     * @return int|null null if they were never checked
     */
    public function getCheckedAt(): ?int
    {
        $time = $this->flagManager->getFlagData(self::FLAG_CHECKED_AT);

        return is_numeric($time) ? (int)$time : null;
    }
}
