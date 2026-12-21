<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\IConfig;

/**
 * Reads the wallpapers of the Rotating Wallpapers app, to import them
 *
 * That app stores its files directly in the data directory, outside of the file cache,
 * so they are read from there. Only reads, and works without that app being installed.
 */
class RotatingWallpapers {
	private const APP_ID = 'rotatingwallpapers';
	private const INTERVALS = [
		'every10sec' => 10,
		'every5min' => 300,
		'every30min' => 1800,
		'every1h' => 3600,
		'every3h' => 10800,
		'daily' => 86400,
	];

	public function __construct(
		private readonly IConfig $config,
	) {
	}

	/**
	 * @return array<string, string> id => path of the rotating wallpapers
	 */
	public function getImages(): array {
		$dir = $this->getBasePath() . '/wallpapers';
		$images = [];
		foreach (is_dir($dir) ? (scandir($dir) ?: []) : [] as $file) {
			if (ImageLibrary::isValidId($file) && is_file("$dir/$file")) {
				$images[$file] = "$dir/$file";
			}
		}

		return $images;
	}

	/**
	 * Get the path of the wallpaper for guests
	 */
	public function getPublicImage(): ?string {
		$path = $this->getBasePath() . '/publicWallpaper.png';

		return is_file($path) ? $path : null;
	}

	/**
	 * Get the rotation interval in seconds
	 */
	public function getInterval(): int {
		$config = @file_get_contents($this->getBasePath() . '/config.json');
		$mode = $config !== false ? (json_decode($config, true)['rotationMode'] ?? null) : null;

		return is_string($mode) ? (self::INTERVALS[$mode] ?? 3600) : 3600;
	}

	private function getBasePath(): string {
		$dataDir = rtrim((string)$this->config->getSystemValue('datadirectory', ''), '/');
		$instanceId = (string)$this->config->getSystemValue('instanceid', '');

		return "$dataDir/appdata_$instanceId/" . self::APP_ID;
	}
}
