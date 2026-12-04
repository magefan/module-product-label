<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\ProductLabel\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\Framework\Filesystem\Io\File as IoFile;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Images to choose for a label image: ready images of the module and images uploaded before
 */
class ImageLibrary
{
    /**
     * Folder of label images in pub/media
     */
    public const MEDIA_PATH = 'magefan_product_label';

    /**
     * Ready images are copied to this subfolder of MEDIA_PATH, so a label stores them as any uploaded image
     */
    public const PRESETS_FOLDER = 'presets';

    /**
     * Subfolders of MEDIA_PATH that are not uploaded images
     */
    private const NOT_UPLOADED_FOLDERS = ['tmp', self::PRESETS_FOLDER];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'gif', 'png', 'svg', 'webp'];

    /**
     * @var FileDriver
     */
    private $fileDriver;

    /**
     * @var ModuleDirReader
     */
    private $moduleDirReader;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var WriteInterface
     */
    private $mediaDirectory;

    /**
     * @var IoFile
     */
    private $ioFile;

    /**
     * Constructor
     *
     * @param Filesystem $filesystem
     * @param FileDriver $fileDriver
     * @param ModuleDirReader $moduleDirReader
     * @param StoreManagerInterface $storeManager
     * @param IoFile $ioFile
     */
    public function __construct(
        Filesystem $filesystem,
        FileDriver $fileDriver,
        ModuleDirReader $moduleDirReader,
        StoreManagerInterface $storeManager,
        IoFile $ioFile
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->fileDriver = $fileDriver;
        $this->moduleDirReader = $moduleDirReader;
        $this->storeManager = $storeManager;
        $this->ioFile = $ioFile;
    }

    /**
     * Groups of images for the image field: images uploaded before, then the ready images
     *
     * @return array
     */
    public function getImageGroups(): array
    {
        return [
            ['title' => __('Your Images'), 'images' => $this->getUploadedImages()],
            ['title' => __('Ready Images'), 'images' => $this->getPresets()],
        ];
    }

    /**
     * Ready images, copied to pub/media if they are not there yet
     *
     * @return array of image data, see getImageData()
     */
    private function getPresets(): array
    {
        $images = [];
        foreach ($this->getPresetFiles() as $presetFile) {
            $fileName = $this->ioFile->getPathInfo($presetFile)['basename'];
            $mediaPath = self::MEDIA_PATH . '/' . self::PRESETS_FOLDER . '/' . $fileName;
            $this->copyToMedia($presetFile, $mediaPath);
            $images[] = $this->getImageData($mediaPath);
        }

        return $images;
    }

    /**
     * Images uploaded for labels before, the newest first
     *
     * @return array of image data, see getImageData()
     */
    private function getUploadedImages(): array
    {
        $paths = array_filter($this->getMediaFiles(), [$this, 'isUploadedImage']);

        $modifiedAt = array_map(function ($path) {
            return $this->mediaDirectory->stat($path)['mtime'] ?? 0;
        }, $paths);
        array_multisort($modifiedAt, SORT_DESC, $paths);

        return array_map([$this, 'getImageData'], $paths);
    }

    /**
     * Image data in the format of the image uploader value
     *
     * @param string $mediaPath path in pub/media
     * @return array
     */
    private function getImageData(string $mediaPath): array
    {
        return [
            // full path in pub/media: the rule save takes it if the url has no "/media/" (e.g. CDN)
            'name' => $mediaPath,
            'url' => $this->getMediaUrl() . $mediaPath,
            'size' => $this->mediaDirectory->stat($mediaPath)['size'] ?? 0,
            'title' => $this->getTitle($mediaPath),
        ];
    }

    /**
     * Title from the file name: "02-free-shipping.png" => "Free shipping"
     *
     * @param string $path
     * @return string
     */
    private function getTitle(string $path): string
    {
        $name = preg_replace('/^\d+-/', '', $this->ioFile->getPathInfo($path)['filename']);

        return ucfirst(str_replace(['-', '_'], ' ', $name));
    }

    /**
     * The files are sorted by the number in their names: the most attractive and useful images first
     *
     * @return array absolute paths of the ready images of the module
     */
    private function getPresetFiles(): array
    {
        $folder = $this->moduleDirReader->getModuleDir(Dir::MODULE_VIEW_DIR, 'Magefan_ProductLabel')
            . '/adminhtml/web/images/presets';

        $files = $this->fileDriver->isDirectory($folder) ? $this->fileDriver->readDirectory($folder) : [];
        sort($files);

        return $files;
    }

    /**
     * Copy a ready image to pub/media, again if the image of the module was changed (e.g. by a module update)
     *
     * @param string $sourceFile absolute path
     * @param string $mediaPath path in pub/media
     * @return void
     */
    private function copyToMedia(string $sourceFile, string $mediaPath): void
    {
        if (!$this->isCopiedToMedia($sourceFile, $mediaPath)) {
            $this->mediaDirectory->writeFile($mediaPath, $this->fileDriver->fileGetContents($sourceFile));
        }
    }

    /**
     * Check that the ready image is in pub/media and is the same size as the image of the module
     *
     * @param string $sourceFile absolute path
     * @param string $mediaPath path in pub/media
     * @return bool
     */
    private function isCopiedToMedia(string $sourceFile, string $mediaPath): bool
    {
        return $this->mediaDirectory->isExist($mediaPath)
            && $this->mediaDirectory->stat($mediaPath)['size'] === $this->fileDriver->stat($sourceFile)['size'];
    }

    /**
     * Get all files and folders of label images in pub/media
     *
     * @return array paths in pub/media
     */
    private function getMediaFiles(): array
    {
        if (!$this->mediaDirectory->isDirectory(self::MEDIA_PATH)) {
            return [];
        }

        return $this->mediaDirectory->readRecursively(self::MEDIA_PATH);
    }

    /**
     * Check that the file is an image uploaded by the admin, not a ready or temporary one
     *
     * @param string $mediaPath
     * @return bool
     */
    private function isUploadedImage(string $mediaPath): bool
    {
        $folder = explode('/', substr($mediaPath, strlen(self::MEDIA_PATH) + 1))[0];

        return !in_array($folder, self::NOT_UPLOADED_FOLDERS, true) && $this->isImage($mediaPath);
    }

    /**
     * Check the file extension
     *
     * @param string $path
     * @return bool
     */
    private function isImage(string $path): bool
    {
        $extension = $this->ioFile->getPathInfo($path)['extension'] ?? '';

        return in_array(strtolower($extension), self::IMAGE_EXTENSIONS, true);
    }

    /**
     * Get the base media URL of the current store
     *
     * @return string
     */
    private function getMediaUrl(): string
    {
        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
    }
}
