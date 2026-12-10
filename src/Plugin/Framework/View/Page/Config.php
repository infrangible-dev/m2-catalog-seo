<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Framework\View\Page;

use Infrangible\CatalogSeo\Model\Config as ModuleConfig;
use Infrangible\CatalogSeo\Model\Text;
use Magento\Framework\View\Page\Config as Subject;

/**
 * Shortens the meta title and the meta description of the pages to the maximum lengths of the settings, and removes
 * the microdata of products (schema.org Product of Luma) from the body of product pages if the structured data of
 * products is shown, so that search engines find one product per page.
 */
class Config
{
    /** The type of the microdata of product pages. */
    private const PRODUCT_ITEM_TYPE = 'http://schema.org/Product';

    /**
     * @param ModuleConfig $config
     * @param Text $text
     */
    public function __construct(protected ModuleConfig $config, protected Text $text)
    {
    }

    /**
     * Shortens the meta title.
     *
     * @param Subject $subject
     * @param string|null $result
     *
     * @return string|null
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetMetaTitle(Subject $subject, ?string $result): ?string
    {
        return $result === null ? null :
            $this->text->truncate($result, $this->config->getNumber('page/title_max_length'));
    }

    /**
     * Shortens the meta description.
     *
     * @param Subject $subject
     * @param string|null $result
     *
     * @return string|null
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetDescription(Subject $subject, ?string $result): ?string
    {
        return $result === null ? null :
            $this->text->truncate($result, $this->config->getNumber('page/title_max_description'));
    }

    /**
     * Removes the microdata of the product from the attributes of the body.
     *
     * @param Subject $subject
     * @param array $result
     * @param string $elementType
     *
     * @phpstan-param array<string, mixed> $result
     *
     * @return array<string, mixed>
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetElementAttributes(Subject $subject, array $result, $elementType): array
    {
        if ($elementType !== Subject::ELEMENT_TYPE_BODY ||
            ($result[ 'itemtype' ] ?? null) !== self::PRODUCT_ITEM_TYPE ||
            ! $this->config->isEnabled('rich_snippets/product')) {

            return $result;
        }

        unset($result[ 'itemtype' ], $result[ 'itemscope' ]);

        return $result;
    }
}
