<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */
declare(strict_types=1);

namespace Magefan\ProductLabel\Ui\DataProvider\Rule;

use Magefan\ProductLabel\Model\ResourceModel\Rule\Collection as GridCollection;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\Document;
use Magefan\ProductLabel\Model\ResourceModel\Rule as ResourceModel;
use Magento\Framework\Api\SearchCriteriaInterface;

class Rule extends GridCollection implements SearchResultInterface
{
    /**
     * @var \Magento\Framework\Api\Search\AggregationInterface
     */
    protected $aggregations;

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Document::class, ResourceModel::class);
    }

    /**
     * Get aggregations
     *
     * @return mixed
     */
    public function getAggregations()
    {
        return $this->aggregations;
    }

    /**
     * Set aggregations
     *
     * @param mixed $aggregations
     * @return mixed
     */
    public function setAggregations($aggregations)
    {
        $this->aggregations = $aggregations;
    }

    /**
     * Get all ids
     *
     * @param mixed $limit
     * @param mixed $offset
     * @return mixed
     */
    public function getAllIds($limit = null, $offset = null)
    {
        return $this->getConnection()->fetchCol($this->_getAllIdsSelect($limit, $offset), $this->_bindParams);
    }

    /**
     * Get search criteria
     *
     * @return mixed
     */
    public function getSearchCriteria()
    {
        return null;
    }

    /**
     * Set search criteria
     *
     * @param SearchCriteriaInterface|null $searchCriteria
     * @return mixed
     */
    public function setSearchCriteria(?SearchCriteriaInterface $searchCriteria = null)
    {
        return $this;
    }

    /**
     * Get total count
     *
     * @return mixed
     */
    public function getTotalCount()
    {
        return $this->getSize();
    }

    /**
     * Set total count
     *
     * @param mixed $totalCount
     * @return mixed
     */
    public function setTotalCount($totalCount)
    {
        return $this;
    }

    /**
     * Set items
     *
     * @param array|null $items
     * @return mixed
     */
    public function setItems(?array $items = null)
    {
        return $this;
    }
}
