<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Controller\Adminhtml\Report;

use Infrangible\CatalogSeo\Model\StructuredData\Check as StructuredDataCheck;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Checks the structured data of all products now and returns to the report.
 */
class Check extends Action implements HttpPostActionInterface
{
    /** The permission for the report. */
    public const ADMIN_RESOURCE = 'Infrangible_CatalogSeo::structured_data';

    /**
     * @param Context $context
     * @param StructuredDataCheck $check
     */
    public function __construct(Context $context, protected StructuredDataCheck $check)
    {
        parent::__construct($context);
    }

    /**
     * Runs the check.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $checked = $this->check->checkAll();

        $this->messageManager->addSuccessMessage(__('Checked the structured data of %1 products.', $checked)->render());

        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('*/*/index');
    }
}
