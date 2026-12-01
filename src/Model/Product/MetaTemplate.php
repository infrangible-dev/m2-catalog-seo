<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\Product;

use Infrangible\CatalogSeo\Model\StructuredData\ProductAttributes;
use Infrangible\CatalogSeo\Model\Text;
use Magento\Catalog\Model\Product;

/**
 * Builds texts of a product from a template with the values of its attributes, for its meta title and description.
 *
 * A placeholder {{code}} stands for the value of the attribute with this code: the labels of options instead of their
 * IDs, the labels of several options joined with commas. Text in square brackets is left out if one of its own
 * placeholders has no value, for example "{{name}}[, {{width}} x {{height}} cm]". Sections can be nested; the
 * placeholders of a nested section only decide on this section.
 */
class MetaTemplate
{
    /** @var array<string, string> The values of the attributes by code, while a template is rendered. */
    private array $values = [];

    /**
     * @param ProductAttributes $productAttributes
     * @param Text $text
     */
    public function __construct(protected ProductAttributes $productAttributes, protected Text $text)
    {
    }

    /**
     * Returns the text of the template for the product as plain text with single spaces.
     *
     * @param Product $product
     * @param string $template
     *
     * @return string
     */
    public function render(Product $product, string $template): string
    {
        $this->values = [];

        [$text] = $this->renderSection($product, $template, 0, false);

        return $this->text->clean($text);
    }

    /**
     * Renders the template from the position to the end of the section.
     *
     * @param Product $product
     * @param string $template
     * @param int $position the position after the opening bracket of the section, 0 for the whole template
     * @param bool $nested whether the section is in square brackets and ends at the closing bracket
     *
     * @return array{0: string, 1: bool, 2: int} the text, whether all placeholders of the section have a value, and the
     *     position after the section
     */
    private function renderSection(Product $product, string $template, int $position, bool $nested): array
    {
        $text = '';
        $complete = true;
        $length = strlen($template);

        while ($position < $length) {
            $character = $template[ $position ];

            if ($character === '[') {
                [$sectionText, $sectionComplete, $position] =
                    $this->renderSection($product, $template, $position + 1, true);

                if ($sectionComplete) {
                    $text .= $sectionText;
                }

                continue;
            }

            if ($character === ']' && $nested) {
                return [$text, $complete, $position + 1];
            }

            $end = str_starts_with(substr($template, $position, 2), '{{') ? strpos($template, '}}', $position) : false;

            if ($end !== false) {
                $attributeCode = trim(substr($template, $position + 2, $end - $position - 2));

                if (! array_key_exists($attributeCode, $this->values)) {
                    $this->values[ $attributeCode ] = $this->getValue($product, $attributeCode);
                }

                if ($this->values[ $attributeCode ] === '') {
                    $complete = false;
                }

                $text .= $this->values[ $attributeCode ];
                $position = $end + 2;

                continue;
            }

            $text .= $character;
            $position++;
        }

        return [$text, $complete, $position];
    }

    /**
     * Returns the value of the attribute of the product, numbers without trailing zeros of their decimals.
     *
     * @param Product $product
     * @param string $attributeCode
     *
     * @return string an empty text if the attribute has no value or does not exist
     */
    private function getValue(Product $product, string $attributeCode): string
    {
        if ($attributeCode === '') {
            return '';
        }

        $value = $this->productAttributes->getAttributeValue($product, $attributeCode);

        if (preg_match('/^-?\d+\.\d+$/', $value) === 1) {
            $value = rtrim(rtrim($value, '0'), '.');
        }

        return $value;
    }
}
