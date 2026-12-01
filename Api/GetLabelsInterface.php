<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */
declare(strict_types=1);

namespace Magefan\ProductLabel\Api;

interface GetLabelsInterface
{
    /**
     * Execute action
     *
     * @param array $productIds
     * @param array $productIdsForProductPage
     * @return array
     */
    public function execute(array $productIds, array $productIdsForProductPage = []): array;

    /**
     * Get available product labels
     *
     * @param \Magefan\ProductLabel\Model\Rule[]|\Magefan\ProductLabel\Model\ResourceModel\Rule\Collection $rules
     * @param array $productRuleIds
     * @param bool $forProductPage
     * @return array
     */
    public function getAvailableProductLabels($rules, $productRuleIds, bool $forProductPage = false): array;
}
