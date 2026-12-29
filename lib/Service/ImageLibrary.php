<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IL10N;
use OCP\IURLGenerator;

/**
 * The wallpapers, stored in the app data of this app
 *
 * @psalm-type Image = array{id: string, name: string}
 * @psalm-type ImageWithUrl = array{id: string, name: string, url: string}
 */
class ImageLibrary {
	public const MAX_SIZE = 25 * 1024 * 1024;

	private const FOLDER = 'wallpapers';
	private const TYPES = [
		'image/jpeg' => 'jpg',
		'image/png' => 'png',
		'image/webp' => 'webp',
		'image/gif' => 'gif',
	];

	public function __construct(
		private readonly IAppData $appData,
		private readonly SettingsStore $store,
		private readonly IURLGenerator $urlGenerator,
		private readonly IL10N $l10n,
	) {
	}

	public function getUrl(string $id): string {
		return $this->urlGenerator->linkToRoute('theming_domain.Wallpaper.image', ['id' => $id]);
	}

	/**
	 * @param Image $image
	 * @return ImageWithUrl
	 */
	public function withUrl(array $image): array {
		return [...$image, 'url' => $this->getUrl($image['id'])];
	}

	/**
	 * @return list<Image> in the order they were added
	 */
	public function getAll(): array {
		$stored = $this->store->getAll(SettingsStore::IMAGE);
		uasort($stored, static fn (array $a, array $b): int => ($a['added'] ?? 0) <=> ($b['added'] ?? 0));

		$images = [];
		foreach ($stored as $id => $image) {
			$images[] = ['id' => (string)$id, 'name' => (string)($image['name'] ?? $id)];
		}

		return $images;
	}

	/**
	 * @return list<string>
	 */
	public function getIds(): array {
		return array_map(static fn (array $image): string => $image['id'], $this->getAll());
	}

	public function has(string $id): bool {
		return $this->store->get(SettingsStore::IMAGE, $id) !== null;
	}

	/**
	 * Add an image
	 *
	 * @param string $path temporary file with the image
	 * @param string $name name to show
	 * @param string|null $id the id to use without extension, a random one if null
	 * @return Image
	 * @throws \InvalidArgumentException if the file is not a supported image
	 */
	public function add(string $path, string $name, ?string $id = null): array {
		$size = @filesize($path);
		if ($size === false || $size === 0 || $size > self::MAX_SIZE) {
			throw new \InvalidArgumentException($this->l10n->t('The file is empty or too large.'));
		}

		$mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
		if (!isset(self::TYPES[$mime]) || @getimagesize($path) === false) {
			throw new \InvalidArgumentException($this->l10n->t('Only JPEG, PNG, WebP and GIF images are supported.'));
		}

		// The extension always matches the content
		$id = ($id ?? bin2hex(random_bytes(16))) . '.' . self::TYPES[$mime];
		if (!self::isValidId($id)) {
			throw new \InvalidArgumentException('Invalid id');
		}

		$content = fopen($path, 'rb');
		if ($content === false) {
			throw new \InvalidArgumentException('The file cannot be read');
		}
		try {
			$this->getFolder()->newFile($id, $content);
		} finally {
			/** @psalm-suppress RedundantCondition newFile() may have closed it */
			if (is_resource($content)) {
				fclose($content);
			}
		}

		$name = mb_substr(trim(mb_scrub($name)), 0, 200);
		$name = $name !== '' ? $name : $id;
		$this->store->set(SettingsStore::IMAGE, $id, ['name' => $name, 'added' => microtime(true)]);

		return ['id' => $id, 'name' => $name];
	}

	public function delete(string $id): void {
		// Before the id is removed, getFile() only finds images in the library
		$this->getFile($id)?->delete();
		$this->store->delete(SettingsStore::IMAGE, $id);
	}

	/**
	 * Delete all files, the caller deletes the app config
	 */
	public function deleteAllFiles(): void {
		try {
			$this->appData->getFolder(self::FOLDER)->delete();
		} catch (NotFoundException) {
			// Nothing was uploaded
		}
	}

	public function getFile(string $id): ?ISimpleFile {
		if (!self::isValidId($id) || !$this->has($id)) {
			return null;
		}

		try {
			return $this->getFolder()->getFile($id);
		} catch (NotFoundException) {
			return null;
		}
	}

	public function getMimeType(string $id): string {
		return array_search(pathinfo($id, PATHINFO_EXTENSION), self::TYPES, true) ?: 'application/octet-stream';
	}

	public static function isValidId(string $id): bool {
		return preg_match('/^[A-Za-z0-9_-]{1,64}\.(jpg|png|webp|gif)$/D', $id) === 1;
	}

	private function getFolder(): ISimpleFolder {
		try {
			return $this->appData->getFolder(self::FOLDER);
		} catch (NotFoundException) {
			return $this->appData->newFolder(self::FOLDER);
		}
	}
}
