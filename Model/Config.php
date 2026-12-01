<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */
declare(strict_types=1);

namespace Magefan\ProductLabel\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Serialize\SerializerInterface;

class Config
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var SerializerInterface
     */
    protected $serializer;

    /**
     * @var null
     */
    protected $customPositions = null;

    /**
     * Extension enabled config path
     */
    public const XML_PATH_EXTENSION_ENABLED = 'mfproductlabel/general/enabled';

    public const XML_PATH_GENERAL_LABELS_PER_PRODUCT = 'mfproductlabel/general/labels_per_product';

    public const XML_PATH_GENERAL_CSS_CLASS_PARENT_LABEL_CONTAINER =
        'mfproductlabel/general/css_class_parent_label_container';

    public const XML_PATH_GENERAL_PRODUCT_PAGE_CONTAINER_SELECTOR = 'mfproductlabel/general/pp_selector';

    public const XML_PATH_GENERAL_LIST_PAGE_CONTAINER_SELECTOR = 'mfproductlabel/general/pl_selector';

    public const XML_PATH_EXCLUDE_PAGE_TYPES = 'mfproductlabel/general/exclude_page_types';

    public const XML_PATH_CUSTOM_POSITIONS = 'mfproductlabel/general/custom_positions';

    public const XML_PATH_RULE_VALIDATION_SCOPE = 'mfproductlabel/general/rule_validation_scope';

    public const SPLITTERS_FOR_CUSTOM_POSITIONS = '<!--mfcp_splitter--!>';

    /**
     * Constructor
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param SerializerInterface $serializer
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        SerializerInterface $serializer
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->serializer = $serializer;
    }

    /**
     * Retrieve true if product label module is enabled
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function isEnabled($storeId = null): bool
    {
        return (bool)$this->getConfig(self::XML_PATH_EXTENSION_ENABLED, $storeId);
    }

    /**
     * Get labels per product
     *
     * @param int|string|null $storeId
     * @return int
     */
    public function getLabelsPerProduct($storeId = null): int
    {
        return (int)$this->getConfig(self::XML_PATH_GENERAL_LABELS_PER_PRODUCT, $storeId);
    }

    /**
     * Get product page container selector
     *
     * @param mixed $storeId
     * @return string
     */
    public function getProductPageContainerSelector($storeId = null): string
    {
        return (string)$this->getConfig(self::XML_PATH_GENERAL_PRODUCT_PAGE_CONTAINER_SELECTOR, $storeId);
    }

    /**
     * Get product list container selector
     *
     * @param mixed $storeId
     * @return string
     */
    public function getProductListContainerSelector($storeId = null): string
    {
        return (string)$this->getConfig(self::XML_PATH_GENERAL_LIST_PAGE_CONTAINER_SELECTOR, $storeId);
    }

    /**
     * Retrieve store config value
     *
     * @param string $path
     * @param int|string|null $storeId
     * @return mixed
     */
    public function getConfig($path, $storeId = null)
    {
        return $this->scopeConfig->getValue(
            $path,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get exclude page types
     *
     * @return array
     */
    public function getExcludePageTypes(): array
    {
        $pageTypes = (string)$this->scopeConfig->getValue(self::XML_PATH_EXCLUDE_PAGE_TYPES);

        return explode(',', $pageTypes);
    }

    /**
     * Get custom positions
     *
     * @return array
     */
    public function getCustomPositions(): array
    {
        if (null == $this->customPositions) {
            $this->customPositions = [];

            try {
                $customPositions = $this->serializer->unserialize($this->getConfig(self::XML_PATH_CUSTOM_POSITIONS));
            } catch (\InvalidArgumentException $e) {
                return $this->customPositions;
            }

            foreach ($customPositions as $positionData) {
                $this->customPositions[$positionData['position']] = $positionData['position'];
            }
        }

        return $this->customPositions;
    }

    /**
     * Get rule validation scope
     *
     * @return int
     */
    public function getRuleValidationScope(): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_PATH_RULE_VALIDATION_SCOPE);
    }
}
