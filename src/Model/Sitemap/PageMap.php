<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\Sitemap;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\Sitemap\Model\ISitemapUrl;
use Infrangible\Sitemap\Model\SitemapUrlDataObjectAttributeFactory;
use Infrangible\Sitemap\Model\SitemapUrlDataObjectFactory;

/**
 * Adds the title and the rating of pages to the URLs of the sitemap as PageMap (DataObject "document").
 */
class PageMap
{
    /**
     * @param Config $config
     * @param SitemapUrlDataObjectFactory $sitemapUrlDataObjectFactory
     * @param SitemapUrlDataObjectAttributeFactory $sitemapUrlDataObjectAttributeFactory
     */
    public function __construct(
        protected Config $config,
        protected SitemapUrlDataObjectFactory $sitemapUrlDataObjectFactory,
        protected SitemapUrlDataObjectAttributeFactory $sitemapUrlDataObjectAttributeFactory
    ) {
    }

    /**
     * Checks whether the PageMap is added to the sitemap.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled('sitemap/enable');
    }

    /**
     * Checks whether the titles are added.
     *
     * @return bool
     */
    public function isTitleEnabled(): bool
    {
        return $this->config->isEnabled('sitemap/title');
    }

    /**
     * Checks whether the ratings of products are added.
     *
     * @return bool
     */
    public function isReviewEnabled(): bool
    {
        return $this->config->isEnabled('sitemap/review');
    }

    /**
     * Adds the document with the attributes that are not empty to the URL, no document if all are empty.
     *
     * @param ISitemapUrl $sitemapUrl
     * @param array $attributes the values by attribute name
     *
     * @phpstan-param array<string, string> $attributes
     *
     * @return void
     */
    public function addDocument(ISitemapUrl $sitemapUrl, array $attributes): void
    {
        $attributes = array_filter($attributes, static fn(string $value): bool => $value !== '');

        if (count($attributes) === 0) {
            return;
        }

        $document = $this->sitemapUrlDataObjectFactory->create();

        $document->setType('document');

        foreach ($attributes as $name => $value) {
            $attribute = $this->sitemapUrlDataObjectAttributeFactory->create();

            $attribute->setName($name);
            $attribute->setValue($value);

            $document->addAttribute($attribute);
        }

        $sitemapUrl->addDataObject($document);
    }
}
