<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Framework\Pricing\Render;

use Infrangible\CatalogSeo\Model\Config;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\Render\RendererPool as Subject;
use Magento\Framework\Pricing\SaleableInterface;

/**
 * Renders the price of product pages without the microdata of the offer (schema.org Offer of Luma) if the structured
 * data of products is shown: without the microdata of the product on the body, it would be an offer of its own.
 */
class RendererPool
{
    /**
     * @param Config $config
     */
    public function __construct(protected Config $config)
    {
    }

    /**
     * Switches off the microdata of the amount.
     *
     * @param Subject $subject
     * @param AmountInterface $amount
     * @param SaleableInterface|null $saleableItem
     * @param PriceInterface|null $price
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @return array{AmountInterface, SaleableInterface|null, PriceInterface|null, array<string, mixed>}
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function beforeCreateAmountRender(
        Subject $subject,
        AmountInterface $amount,
        ?SaleableInterface $saleableItem = null,
        ?PriceInterface $price = null,
        array $data = []
    ): array {
        if (($data[ 'schema' ] ?? false) && $this->config->isEnabled('rich_snippets/product')) {
            $data[ 'schema' ] = false;
        }

        return [$amount, $saleableItem, $price, $data];
    }
}
