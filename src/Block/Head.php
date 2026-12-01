<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Block;

use Exception;
use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\StructuredData\Organization;
use Infrangible\CatalogSeo\Model\StructuredData\Product as ProductData;
use Infrangible\CatalogSeo\Model\StructuredData\Website;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use JsonException;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Psr\Log\LoggerInterface;

/**
 * Adds the structured data, the Open Graph, Facebook and Twitter Card tags to the head of the pages.
 *
 * The methods do not throw, the template calls them.
 */
class Head extends Template
{
    /** @var bool Whether the current category and product were read from the registry. */
    private bool $registryRead = false;

    /** @var Category|null The current category. */
    private ?Category $category = null;

    /** @var Product|null The current product. */
    private ?Product $product = null;

    /**
     * @param Context $context
     * @param Config $config
     * @param Website $website
     * @param Organization $organization
     * @param ProductData $productData
     * @param Text $text
     * @param Registry $registryHelper
     * @param Stores $storeHelper
     * @param LoggerInterface $logging
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Config $config,
        protected Website $website,
        protected Organization $organization,
        protected ProductData $productData,
        protected Text $text,
        protected Registry $registryHelper,
        protected Stores $storeHelper,
        protected LoggerInterface $logging,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the current category on category pages.
     *
     * @return Category|null
     */
    public function getCategory(): ?Category
    {
        $this->readRegistry();

        return $this->product === null ? $this->category : null;
    }

    /**
     * Returns the current product on product pages.
     *
     * @return Product|null
     */
    public function getProduct(): ?Product
    {
        $this->readRegistry();

        return $this->product;
    }

    /**
     * Reads the current category and product from the registry.
     *
     * @return void
     */
    private function readRegistry(): void
    {
        if ($this->registryRead) {
            return;
        }

        $category = $this->registryHelper->registry('current_category');
        $product = $this->registryHelper->registry('current_product');

        $this->category = $category instanceof Category ? $category : null;
        $this->product = $product instanceof Product ? $product : null;
        $this->registryRead = true;
    }

    /**
     * Checks whether the page shows a product.
     *
     * @return bool
     */
    public function isProductPage(): bool
    {
        return $this->getProduct() !== null;
    }

    /**
     * Returns the enabled structured data of the page as JSON for script tags.
     *
     * @return list<string>
     */
    public function getStructuredData(): array
    {
        $structuredData = [];

        try {
            if ($this->website->isEnabled()) {
                $structuredData[] = $this->encode($this->website->getData());
            }

            if ($this->organization->isEnabled()) {
                $structuredData[] = $this->encode($this->organization->getData());
            }

            $product = $this->getProduct();

            if ($product !== null && $this->productData->isEnabled()) {
                $structuredData[] = $this->encode($this->productData->getData($product));
            }
        } catch (Exception $exception) {
            // the page is shown without the structured data that failed
            $this->logging->error($exception);
        }

        return $structuredData;
    }

    /**
     * Returns the data as JSON that can be placed into a script tag.
     *
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @return string
     * @throws JsonException
     */
    private function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
    }

    /**
     * Checks whether the Open Graph tags are shown.
     *
     * @return bool
     */
    public function isOpenGraphEnabled(): bool
    {
        return $this->config->isEnabled('open_graph/enable');
    }

    /**
     * Returns the Open Graph type of the page.
     *
     * @return string
     */
    public function getOpenGraphType(): string
    {
        return $this->isProductPage() ? 'product' : ($this->getCategory() !== null ? 'product.group' : 'website');
    }

    /**
     * Returns the title of the page: the name of the category or product, else the title of the page.
     *
     * @return string
     */
    public function getPageTitle(): string
    {
        $category = $this->getCategory();
        $product = $this->getProduct();

        if ($product !== null) {
            $title = $product->getName();
        } elseif ($category !== null) {
            $title = $category->getName();
        } else {
            $title = $this->pageConfig->getTitle()->getShort();
        }

        $title = $this->text->clean($title);

        return $title !== '' ? $title : $this->text->clean($this->config->getStoreValue('design/head/default_title'));
    }

    /**
     * Returns the description of the page.
     *
     * The description of the category or the short description of the product, else the meta description of the page,
     * else the default description of the store.
     *
     * @return string
     */
    public function getPageDescription(): string
    {
        $category = $this->getCategory();
        $product = $this->getProduct();

        if ($product !== null) {
            $description = $product->getData('short_description');
        } elseif ($category !== null) {
            $description = $category->getData('description');
        } else {
            $description = $this->pageConfig->getDescription();
        }

        $description = $this->text->clean($description);

        if ($description === '') {
            $description = $this->text->clean($this->pageConfig->getDescription());
        }

        $description = $this->text->truncate($description, $this->config->getNumber('page/title_max_description'));

        return $description !== '' ? $description :
            $this->text->clean($this->config->getStoreValue('design/head/default_description'));
    }

    /**
     * Returns the URL of the page without parameters, for products without category path.
     *
     * @return string
     */
    public function getPageUrl(): string
    {
        $category = $this->getCategory();
        $product = $this->getProduct();

        if ($product !== null) {
            return $product->getUrlModel()->getUrl($product, ['_ignore_category' => true]);
        }

        if ($category !== null) {
            return $category->getUrl();
        }

        return explode('?', $this->_urlBuilder->getCurrentUrl())[ 0 ];
    }

    /**
     * Returns the URL of the image of the product on product pages, else of the logo of the store.
     *
     * @return string
     */
    public function getImageUrl(): string
    {
        $product = $this->getProduct();
        $imageUrl = $product !== null ? $this->productData->getImageUrl($product) : '';

        return $imageUrl !== '' ? $imageUrl : $this->storeHelper->getSiteLogo();
    }

    /**
     * Returns the name of the store.
     *
     * @return string
     */
    public function getSiteName(): string
    {
        return $this->config->getStoreValue('general/store_information/name');
    }

    /**
     * Checks whether the Facebook app ID is shown.
     *
     * @return bool
     */
    public function isFacebookEnabled(): bool
    {
        return $this->config->isEnabled('facebook/enable') && $this->getFacebookAppId() !== '';
    }

    /**
     * Returns the Facebook app ID.
     *
     * @return string
     */
    public function getFacebookAppId(): string
    {
        return $this->config->getValue('facebook/app_id');
    }

    /**
     * Checks whether the Twitter Card tags are shown.
     *
     * @return bool
     */
    public function isTwitterCardEnabled(): bool
    {
        return $this->config->isEnabled('twitter_card/enable');
    }

    /**
     * Returns the user name of the shop on X (Twitter), with a leading @.
     *
     * @return string an empty text if there is none
     */
    public function getTwitterUserName(): string
    {
        $userName = ltrim($this->config->getValue('twitter_card/user_name'), '@');

        return $userName !== '' ? '@' . $userName : '';
    }
}
