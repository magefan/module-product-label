<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\ProductLabel\Controller\Adminhtml\Rule;

use Magefan\ProductLabel\Model\ImageLibrary;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;

/**
 * Images to choose for a label image in the rule form
 */
class Images extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magefan_ProductLabel::rule';

    /**
     * @var ImageLibrary
     */
    private $imageLibrary;

    /**
     * Constructor
     *
     * @param Context $context
     * @param ImageLibrary $imageLibrary
     */
    public function __construct(Context $context, ImageLibrary $imageLibrary)
    {
        parent::__construct($context);
        $this->imageLibrary = $imageLibrary;
    }

    /**
     * Return ready and uploaded images as JSON
     *
     * @return Json
     */
    public function execute()
    {
        /** @var Json $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        return $result->setData($this->imageLibrary->getImageGroups());
    }
}
