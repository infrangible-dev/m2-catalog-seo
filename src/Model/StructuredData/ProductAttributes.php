<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\Core\Helper\Attribute;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;

/**
 * Reads the values of the product properties of the structured data from the attributes chosen in the settings.
 */
class ProductAttributes
{
    /** The properties of products that are read from attributes, in the order of the structured data. */
    public const PROPERTIES = [
        'name',
        'description',
        'brand',
        'manufacturer',
        'model',
        'mpn',
        'gtin',
        'gtin8',
        'gtin12',
        'gtin13',
        'gtin14',
        'color',
        'material',
        'weight',
        'depth',
        'height',
        'width'
    ];

    /** @var array<int|string, string> The codes of the attributes by ID, an empty text for missing attributes. */
    private array $attributeCodes = [];

    /**
     * @param Config $config
     * @param Attribute $attributeHelper
     * @param Text $text
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected Attribute $attributeHelper,
        protected Text $text,
        protected Variables $variables
    ) {
    }

    /**
     * Checks whether the property is shown.
     *
     * @param string $property
     *
     * @return bool
     */
    public function isEnabled(string $property): bool
    {
        return $this->config->isEnabled('rich_snippets/' . $property);
    }

    /**
     * Returns the value of the property as plain text, with the labels of options instead of their IDs.
     *
     * The value comes from the chosen attribute, else from the fallback attribute, else from the attribute with the
     * code of the property, else from the setting "Default Value" of the property.
     *
     * @param Product $product
     * @param string $property
     *
     * @return string an empty text if no attribute has a value and there is no default value
     */
    public function getValue(Product $product, string $property): string
    {
        $path = sprintf('rich_snippets/%s_attribute_id', $property);

        $attributeCodes = [
            $this->getAttributeCode($this->config->getValue($path)),
            $this->getAttributeCode($this->config->getValue($path . '_backup')),
            $property
        ];

        foreach (array_unique(array_filter($attributeCodes)) as $attributeCode) {
            $value = $this->getAttributeValue($product, $attributeCode);

            if ($value !== '') {
                return $value;
            }
        }

        return $this->text->clean($this->config->getValue(sprintf('rich_snippets/%s_default', $property)));
    }

    /**
     * Returns the code of the attribute of the setting.
     *
     * The setting holds the code of the attribute; settings saved before version 2.1.0 hold its ID.
     *
     * @param string $value the code or the ID of the attribute
     *
     * @return string an empty text if there is no such attribute
     */
    private function getAttributeCode(string $value): string
    {
        if (preg_match('/^\d+$/', $value) !== 1) {
            return $value;
        }

        if (! array_key_exists($value, $this->attributeCodes)) {
            $attribute = $this->attributeHelper->loadAttribute((int)$value);

            $this->attributeCodes[ $value ] =
                $attribute->getId() ? $this->variables->stringValueOrDefault($attribute->getAttributeCode()) : '';
        }

        return $this->attributeCodes[ $value ];
    }

    /**
     * Returns the value of the attribute of the product in its store as plain text.
     *
     * Options give their labels instead of their IDs, the labels of several options are joined with commas.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return string an empty text if the attribute has no value or does not exist
     */
    public function getAttributeValue(Product $product, string $attributeCode): string
    {
        try {
            $value = $this->attributeHelper->getProductAttributeValue(
                $this->variables->intValue($product->getId()),
                $attributeCode,
                $this->variables->intValue($product->getStoreId())
            );
        } catch (LocalizedException) {
            // no product attribute with this code
            return '';
        }

        if (is_array($value)) {
            $value = implode(', ', array_filter($value, 'is_scalar'));
        }

        return $this->text->clean($value);
    }
}
