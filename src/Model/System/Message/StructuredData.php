<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\System\Message;

use Infrangible\CatalogSeo\Model\StructuredData\Problems;
use Infrangible\CatalogSeo\Model\StructuredData\Validator;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Notification\MessageInterface;
use Magento\Framework\UrlInterface;

/**
 * The message of the admin about products whose structured data has problems, with a link to the report.
 */
class StructuredData implements MessageInterface
{
    /** The permission for the report. */
    public const ADMIN_RESOURCE = 'Infrangible_CatalogSeo::structured_data';

    /** @var array{critical: int, warning: int}|null */
    private ?array $counts = null;

    /**
     * @param Problems $problems
     * @param AuthorizationInterface $authorization
     * @param UrlInterface $urlBuilder
     * @param Escaper $escaper
     */
    public function __construct(
        protected Problems $problems,
        protected AuthorizationInterface $authorization,
        protected UrlInterface $urlBuilder,
        protected Escaper $escaper
    ) {
    }

    /**
     * Returns the identity of the message, which changes with the numbers of products.
     *
     * @return string
     */
    public function getIdentity(): string
    {
        $counts = $this->getCounts();

        return sprintf(
            'infrangible_catalogseo_structured_data_%d_%d',
            $counts[ Validator::SEVERITY_CRITICAL ],
            $counts[ Validator::SEVERITY_WARNING ]
        );
    }

    /**
     * Shows the message to admin users with the permission for the report if products have problems.
     *
     * @return bool
     */
    public function isDisplayed(): bool
    {
        if (! $this->authorization->isAllowed(self::ADMIN_RESOURCE)) {
            return false;
        }

        return array_sum($this->getCounts()) > 0;
    }

    /**
     * Returns the text of the message.
     *
     * @return string
     */
    public function getText(): string
    {
        $counts = $this->getCounts();

        return sprintf(
            '%s <a href="%s">%s</a>',
            $this->escaper->escapeHtml(
                __(
                    'Structured data for Google: %1 products with critical problems, %2 products with warnings.',
                    $counts[ Validator::SEVERITY_CRITICAL ],
                    $counts[ Validator::SEVERITY_WARNING ]
                )->render()
            ),
            $this->escaper->escapeUrl($this->urlBuilder->getUrl('catalog_seo/report/index')),
            $this->escaper->escapeHtml(__('Show the problems')->render())
        );
    }

    /**
     * Returns the severity: major with critical problems, else minor.
     *
     * @return int
     */
    public function getSeverity(): int
    {
        return $this->getCounts()[ Validator::SEVERITY_CRITICAL ] > 0 ? self::SEVERITY_MAJOR : self::SEVERITY_MINOR;
    }

    /**
     * Returns the numbers of products with critical problems and with warnings only.
     *
     * @return array{critical: int, warning: int}
     */
    private function getCounts(): array
    {
        return $this->counts ??= $this->problems->getProductCounts();
    }
}
