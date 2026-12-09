<?php
namespace OCA\Gestion\Service;

use OCP\Files\IRootFolder;
use OCP\Files\File;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;

class FileService {
	private $storage;

	public function __construct(private IRootFolder $rootFolder, private $UserId) {
        if ($UserId) {
            try {
                $this->storage = $rootFolder->getUserFolder($UserId);
            } catch (\OC\User\NoUserException $e) {
            }
        }
    }

    public const LOGO_FILES = ['main' => 'logo.png', 'header' => 'logo_header.png', 'footer' => 'logo_footer.png'];

    public function getCompanyLogos(int $company, string $owner, bool $requireStorage = false): array {
        try {
            // Always resolve the actual owner, including during upgrades without a signed-in user.
            $folder = $this->rootFolder->getUserFolder($owner);
            return array_map(fn (string $suffix): string => $this->readLogo($folder, $company . $suffix), self::LOGO_FILES);
        } catch (\OCP\Files\StorageNotAvailableException | \OCP\Files\StorageInvalidException | NotPermittedException
            | \OC\User\NoUserException | \OCP\Lock\LockedException | \OCP\Encryption\Exceptions\GenericEncryptionException $e) {
            if ($requireStorage) throw new \OCP\Files\StorageNotAvailableException('Company logo storage is unavailable.', 1, $e);
            return array_fill_keys(array_keys(self::LOGO_FILES), 'nothing');
        }
    }

    private function readLogo(\OCP\Files\Folder $folder, string $name): string {
        try {
            $file = $folder->get('/.gestion/' . $name);
            if (!$file instanceof File || $file->getSize() > LogoImage::MAX_INPUT_BYTES) {
                return 'nothing';
            }
            return base64_encode(LogoImage::prepare($file->getContent(), false));
        } catch (\InvalidArgumentException | NotFoundException $e) {
            return 'nothing';
        }
    }

    /** A null image removes this position. The caller has already normalized uploaded images to PNG. */
    public function writeCompanyLogo(int $company, string $position, ?string $png): void {
        $suffix = self::LOGO_FILES[$position] ?? throw new \InvalidArgumentException('Invalid logo position.');
        if (!isset($this->storage)) {
            throw new NotPermittedException('Cannot access the company logo folder.');
        }
        try {
            $folder = $this->storage->get('/.gestion');
        } catch (NotFoundException $e) {
            if ($png === null) return;
            $folder = $this->storage->newFolder('.gestion');
        }
        if (!$folder instanceof \OCP\Files\Folder) {
            throw new NotPermittedException('The logo folder path is not a folder.');
        }
        $name = $company . $suffix;
        try {
            $file = $folder->get($name);
        } catch (NotFoundException $e) {
            if ($png !== null) $folder->newFile($name, $png);
            return;
        }
        if (!$file instanceof File) {
            throw new NotPermittedException('The logo path is not a file.');
        }
        if ($png === null) {
            $file->delete();
        } else {
            $file->putContent($png);
        }
    }

    public function saveContent(string $content, string $folder, string $name): void {
        $folder = trim(StoredText::decode($folder), '/');
        if (preg_match('~(?:^|/)\.{1,2}(?:/|$)|[[:cntrl:]\\\\]~', $folder)
            || $name === '' || preg_match('~[[:cntrl:]/\\\\]~', $name)) {
            throw new \InvalidArgumentException('Invalid document path.');
        }
        try {
            $destination = $this->storage;
            if ($folder !== '') {
                try {
                    $destination = $this->storage->get($folder);
                } catch (NotFoundException) {
                    $destination = $this->storage->newFolder($folder);
                }
            }
            if ($destination instanceof \OCP\Files\Folder) {
                $destination->newFile($name, $content);
            }
        } catch (NotFoundException | NotPermittedException) {
            // The download remains available when the user's archive folder is unavailable.
        }
    }
}
