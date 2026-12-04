<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */
declare(strict_types=1);

namespace Magefan\ProductLabel\Plugin\Frontend\Magento\Framework\Controller;

use Magento\Framework\Controller\ResultInterface as Subject;
use Magento\Framework\App\ResponseInterface;
use Magefan\ProductLabel\Model\Parser\Html;
use Magefan\ProductLabel\Model\Config;

class ResultInterface
{
    /**
     * @var Html
     */
    protected $htmlParser;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var \Magento\Framework\App\RequestInterface
     */
    private $request;

    /**
     * ResultInterface constructor.
     *
     * @param Html $htmlParser
     * @param Config $config
     * @param \Magento\Framework\App\RequestInterface $request
     */
    public function __construct(
        Html $htmlParser,
        Config $config,
        \Magento\Framework\App\RequestInterface $request
    ) {
        $this->htmlParser = $htmlParser;
        $this->config = $config;
        $this->request = $request;
    }

    /**
     * After render result
     *
     * @param Subject $subject
     * @param Subject $result
     * @param ResponseInterface $response
     * @return Subject
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function afterRenderResult(
        Subject $subject,
        Subject $result,
        ResponseInterface $response
    ) {
        if (!$this->config->isEnabled()
            || in_array($this->request->getFullActionName(), $this->config->getExcludePageTypes())
        ) {
            return $result;
        }

        $html = $response->getBody();

        if (false !== strpos($html, Html::COMMENT_PREFIX)
            || false !== strpos($html, Html::COMMENT_PREFIX_GALLERY)
        ) {
            $response->setBody($this->htmlParser->execute($html));
        }

        return $result;
    }
}
