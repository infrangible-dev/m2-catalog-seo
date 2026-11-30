<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\Core\Helper\Stores;
use Magento\Framework\UrlInterface;

/**
 * The structured data of the website (schema.org WebSite) of the current store.
 */
class Website
{
    /**
     * @param Config $config
     * @param Stores $storeHelper
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        protected Config $config,
        protected Stores $storeHelper,
        protected UrlInterface $urlBuilder
    ) {
    }

    /**
     * Checks whether the structured data of the website is shown.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled('rich_snippets/website');
    }

    /**
     * Returns the structured data of the website.
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'url'      => $this->storeHelper->getWebUrl()
        ];

        $name = $this->config->getStoreValue('general/store_information/name');

        if ($name !== '') {
            $data[ 'name' ] = $name;
        }

        if ($this->config->isEnabled('rich_snippets/search_action')) {
            $data[ 'potentialAction' ] = [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $this->urlBuilder->getUrl('catalogsearch/result') . '?q={search_term_string}'
                ],
                'query-input' => 'required name=search_term_string'
            ];
        }

        return $data;
    }
}
