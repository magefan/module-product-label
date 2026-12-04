<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\ProductLabel\ViewModel;

use Magefan\Community\Api\GetModuleVersionInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Installed Product Label plan, to lock the rule form options of the higher plans
 */
class VersionsManager implements ArgumentInterface
{
    public const PLAN_BASIC = 'Basic';
    public const PLAN_PLUS = 'Plus';
    public const PLAN_EXTRA = 'Extra';

    /**
     * @var GetModuleVersionInterface
     */
    private $getModuleVersion;

    /**
     * @param GetModuleVersionInterface $getModuleVersion
     */
    public function __construct(GetModuleVersionInterface $getModuleVersion)
    {
        $this->getModuleVersion = $getModuleVersion;
    }

    /**
     * Get the installed plan: Basic, Plus or Extra
     *
     * @return string
     */
    public function getCurrentPlan(): string
    {
        if ($this->getModuleVersion->execute('Magefan_ProductLabelExtra')) {
            return self::PLAN_EXTRA;
        }

        if ($this->getModuleVersion->execute('Magefan_ProductLabelPlus')) {
            return self::PLAN_PLUS;
        }

        return self::PLAN_BASIC;
    }
}
