<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Block\Adminhtml;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\StructuredData\Problems;
use Infrangible\CatalogSeo\Model\StructuredData\Validator;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Phrase;

/**
 * The report of the problems of the structured data of the products, per product and store view.
 */
class StructuredData extends Template
{
    /**
     * @param Context $context
     * @param Problems $problems
     * @param Validator $structuredDataValidator
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Problems $problems,
        protected Validator $structuredDataValidator,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the products with problems and their problems, the critical ones first.
     *
     * @return list<array{product_id: int, store_id: int, sku: string, name: string,
     *     problems: list<array{code: string, feature: string, severity: string}>}>
     */
    public function getProducts(): array
    {
        $products = [];

        foreach ($this->problems->getRows() as $row) {
            $key = sprintf('%d-%d', $row[ 'product_id' ], $row[ 'store_id' ]);

            $products[ $key ] ??= [
                'product_id' => $row[ 'product_id' ],
                'store_id'   => $row[ 'store_id' ],
                'sku'        => $row[ 'sku' ],
                'name'       => $row[ 'name' ],
                'problems'   => []
            ];

            $products[ $key ][ 'problems' ][] = [
                'code'     => $row[ 'code' ],
                'feature'  => $row[ 'feature' ],
                'severity' => $row[ 'severity' ]
            ];
        }

        return array_values($products);
    }

    /**
     * Returns the numbers of products with critical problems and with warnings only.
     *
     * @return array{critical: int, warning: int}
     */
    public function getCounts(): array
    {
        return $this->problems->getProductCounts();
    }

    /**
     * Returns the time of the last check of all products in the time zone of the admin.
     *
     * @return string|null null if they were never checked
     */
    public function getCheckedAt(): ?string
    {
        $time = $this->problems->getCheckedAt();

        return $time === null ? null : $this->formatDate(
            date('Y-m-d H:i:s', $time),
            \IntlDateFormatter::MEDIUM,
            true
        );
    }

    /**
     * Returns the name of the store view.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getStoreName(int $storeId): string
    {
        try {
            return $this->_storeManager->getStore($storeId)->getName();
        } catch (\Exception) {
            return (string)$storeId;
        }
    }

    /**
     * Checks whether the shop has several store views, so the report names them.
     *
     * @return bool
     */
    public function hasSeveralStores(): bool
    {
        return count($this->_storeManager->getStores()) > 1;
    }

    /**
     * Returns the description of a problem.
     *
     * @param string $code
     *
     * @return Phrase
     */
    public function getMessage(string $code): Phrase
    {
        return $this->structuredDataValidator->getMessage($code);
    }

    /**
     * Returns how to solve a problem.
     *
     * @param string $code
     *
     * @return Phrase|null
     */
    public function getAdvice(string $code): ?Phrase
    {
        return $this->structuredDataValidator->getAdvice($code);
    }

    /**
     * Returns the label of the feature of Google that a problem concerns.
     *
     * @param string $feature
     *
     * @return Phrase
     */
    public function getFeatureLabel(string $feature): Phrase
    {
        return match ($feature) {
            Validator::FEATURE_MERCHANT => __('Merchant Listings'),
            Validator::FEATURE_SNIPPET  => __('Product Snippets'),
            default                     => __('Merchant Listings and Product Snippets')
        };
    }

    /**
     * Returns the label of the severity of a problem.
     *
     * @param string $severity
     *
     * @return Phrase
     */
    public function getSeverityLabel(string $severity): Phrase
    {
        return $severity === Validator::SEVERITY_CRITICAL ? __('Critical') : __('Warning');
    }

    /**
     * Returns the address of the product in the admin.
     *
     * @param int $productId
     * @param int $storeId
     *
     * @return string
     */
    public function getProductUrl(int $productId, int $storeId): string
    {
        return $this->getUrl('catalog/product/edit', ['id' => $productId, 'store' => $storeId]);
    }

    /**
     * Returns the address of the check of all products.
     *
     * @return string
     */
    public function getCheckUrl(): string
    {
        return $this->getUrl('*/*/check');
    }

    /**
     * Returns the address of the settings of the module.
     *
     * @return string
     */
    public function getConfigUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => Config::SECTION]);
    }
}
