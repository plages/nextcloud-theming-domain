<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use Psr\Log\LoggerInterface;

/**
 * Imports the wallpapers and settings of the Rotating Wallpapers app
 */
class Importer {
	public function __construct(
		private readonly RotatingWallpapers $rotatingWallpapers,
		private readonly ImageLibrary $library,
		private readonly WallpaperService $wallpaperService,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Count the wallpapers of Rotating Wallpapers that have not been imported
	 */
	public function countNew(): int {
		$images = array_keys($this->rotatingWallpapers->getImages());

		$new = count(array_diff($images, $this->library->getIds()));

		return $this->rotatingWallpapers->getPublicImage() !== null && !$this->hasPublicImage() ? $new + 1 : $new;
	}

	/**
	 * Import the wallpapers that have not been imported yet
	 *
	 * Their ids stay the same, so the domains that selected them in version 35.1 keep them.
	 *
	 * @return list<string> ids of the imported images
	 */
	public function importImages(): array {
		$imported = [];
		$number = count($this->library->getIds());
		foreach ($this->rotatingWallpapers->getImages() as $id => $path) {
			if ($this->library->has($id)) {
				continue;
			}
			$number++;
			$imported[] = $this->import($path, "Wallpaper $number", pathinfo($id, PATHINFO_FILENAME));
		}

		$public = $this->rotatingWallpapers->getPublicImage();
		if ($public !== null && !$this->hasPublicImage()) {
			$imported[] = $this->import($public, 'Wallpaper for guests', $this->getPublicImageId($public));
		}

		return array_values(array_filter($imported));
	}

	/**
	 * Import everything once, so all domains look like before the upgrade
	 */
	public function importAll(): void {
		$images = array_keys($this->rotatingWallpapers->getImages());
		$public = $this->rotatingWallpapers->getPublicImage();
		if ($images === [] && $public === null) {
			return;
		}

		$this->importImages();
		if ($this->wallpaperService->hasSettings(Domains::OTHERS)) {
			return;
		}

		$images = array_values(array_filter($images, $this->library->has(...)));
		$guestImage = $public !== null ? ($this->findPublicImage($public) ?? '') : '';
		$this->wallpaperService->setSettings(
			Domains::OTHERS,
			$images !== [] || $guestImage !== '' ? WallpaperService::MODE_SELECTION : WallpaperService::MODE_DEFAULT,
			$images,
			$guestImage,
			$this->rotatingWallpapers->getInterval(),
		);
	}

	private function import(string $path, string $name, string $id): ?string {
		try {
			return $this->library->add($path, $name, $id)['id'];
		} catch (\Throwable $e) {
			$this->logger->warning('Could not import wallpaper ' . $path, ['exception' => $e]);
			return null;
		}
	}

	private function hasPublicImage(): bool {
		$public = $this->rotatingWallpapers->getPublicImage();

		return $public !== null && $this->findPublicImage($public) !== null;
	}

	private function findPublicImage(string $path): ?string {
		$base = $this->getPublicImageId($path);
		foreach ($this->library->getIds() as $id) {
			if (pathinfo($id, PATHINFO_FILENAME) === $base) {
				return $id;
			}
		}

		return null;
	}

	/**
	 * The guest wallpaper always has the same file name, so its id depends on its content
	 */
	private function getPublicImageId(string $path): string {
		return 'guest-' . substr((string)hash_file('sha256', $path), 0, 32);
	}
}
