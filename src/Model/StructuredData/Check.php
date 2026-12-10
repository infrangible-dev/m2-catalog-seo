<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

/**
 * Checks the structured data of the products with a page of their own in the active store views and saves their
 * problems. The data is built in the frontend of the store view, as on the product page.
 */
class Check
{
    /**
     * @param Product $product
     * @param Validator $validator
     * @param Problems $problems
     * @param Stores $storeHelper
     * @param Emulation $emulation
     * @param ProductRepositoryInterface $productRepository
     * @param CollectionFactory $collectionFactory
     * @param Visibility $visibility
     * @param Variables $variables
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected Product $product,
        protected Validator $validator,
        protected Problems $problems,
        protected Stores $storeHelper,
        protected Emulation $emulation,
        protected ProductRepositoryInterface $productRepository,
        protected CollectionFactory $collectionFactory,
        protected Visibility $visibility,
        protected Variables $variables,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Checks all products and replaces the saved problems.
     *
     * @return int the number of checked products per store view, added up
     */
    public function checkAll(): int
    {
        $this->problems->delete(null, null);

        $checked = 0;

        foreach ($this->getStores() as $store) {
            $storeId = $this->variables->intValue($store->getId());

            foreach ($this->getProductIds($storeId) as $productId) {
                $this->checkInStore($productId, $storeId);

                $checked++;

                // the repository keeps every loaded product
                if ($checked % 100 === 0 && $this->productRepository instanceof ProductRepository) {
                    $this->productRepository->cleanCache();
                }
            }
        }

        $this->problems->setCheckedAt(time());

        return $checked;
    }

    /**
     * Checks one product in all store views where it has a page, for example after it was saved.
     *
     * @param int $productId
     *
     * @return void
     */
    public function checkProduct(int $productId): void
    {
        $this->problems->delete($productId, null);

        foreach ($this->getStores() as $store) {
            $storeId = $this->variables->intValue($store->getId());

            if (in_array($productId, $this->getProductIds($storeId, $productId), true)) {
                $this->checkInStore($productId, $storeId);
            }
        }
    }

    /**
     * Checks the product in the store view and saves its problems; errors are logged.
     *
     * @param int $productId
     * @param int $storeId
     *
     * @return void
     */
    private function checkInStore(int $productId, int $storeId): void
    {
        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);

        try {
            if (! $this->product->isEnabled()) {
                return;
            }

            $product = $this->productRepository->getById($productId, false, $storeId, true);

            if (! $product instanceof ProductModel) {
                return;
            }

            $problems = $this->validator->validate(
                $this->product->getData($product),
                $this->storeHelper->getStoreConfigFlag('catalog/review/active', false, $storeId)
            );

            $this->problems->save(
                $productId,
                $storeId,
                $this->variables->stringValueOrDefault($product->getSku()),
                $this->variables->stringValueOrDefault($product->getName()),
                $problems
            );
        } catch (NoSuchEntityException) {
            // deleted in the meantime, it has no problems
            return;
        } catch (\Exception $exception) {
            $this->logger->error(
                sprintf(
                    'Could not check the structured data of product %d in store %d: %s',
                    $productId,
                    $storeId,
                    $exception->getMessage()
                )
            );
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }

    /**
     * Returns the active store views.
     *
     * @return list<Store>
     */
    private function getStores(): array
    {
        return array_values(
            array_filter($this->storeHelper->getStores(), static fn(Store $store): bool => (bool)$store->getIsActive())
        );
    }

    /**
     * Returns the IDs of the enabled products that are visible in the catalog or the search of the store view.
     *
     * @param int $storeId
     * @param int|null $productId only this product
     *
     * @return list<int>
     */
    private function getProductIds(int $storeId, ?int $productId = null): array
    {
        $collection = $this->collectionFactory->create();

        $collection->setStoreId($storeId);
        $collection->addStoreFilter($storeId);
        $collection->addAttributeToFilter('status', ['in' => [Status::STATUS_ENABLED]]);
        $collection->addAttributeToFilter('visibility', ['in' => $this->visibility->getVisibleInSiteIds()]);

        if ($productId !== null) {
            $collection->addIdFilter($productId);
        }

        return array_values(array_map([$this->variables, 'intValue'], $collection->getAllIds()));
    }
}
