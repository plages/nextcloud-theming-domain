<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\AppFramework\Services\IAppConfig;

/**
 * Stores every theme, wallpaper setting and image in a value of its own
 *
 * With one value for all of them, two changes at the same moment could undo each other,
 * as web servers also keep the app config in a local cache for some seconds.
 */
class SettingsStore {
	public const THEME = 'theme';
	public const WALLPAPERS = 'wallpaper';
	public const IMAGE = 'image';

	public function __construct(
		private readonly IAppConfig $appConfig,
	) {
	}

	/**
	 * @param self::* $type
	 */
	public function get(string $type, string $name): ?array {
		$stored = $this->appConfig->getAppValueArray(self::getKey($type, $name), lazy: true);

		return is_array($stored['data'] ?? null) ? $stored['data'] : null;
	}

	/**
	 * @param self::* $type
	 */
	public function set(string $type, string $name, array $data): void {
		$this->appConfig->setAppValueArray(self::getKey($type, $name), ['name' => $name, 'data' => $data], lazy: true);
	}

	/**
	 * @param self::* $type
	 */
	public function delete(string $type, string $name): void {
		$this->appConfig->deleteAppValue(self::getKey($type, $name));
	}

	/**
	 * @param self::* $type
	 * @return array<string, array> name => data
	 */
	public function getAll(string $type): array {
		$all = [];
		foreach ($this->appConfig->getAppKeys() as $key) {
			if (!str_starts_with($key, $type . '_')) {
				continue;
			}
			$stored = $this->appConfig->getAppValueArray($key, lazy: true);
			if (is_string($stored['name'] ?? null) && is_array($stored['data'] ?? null)) {
				$all[$stored['name']] = $stored['data'];
			}
		}

		return $all;
	}

	/**
	 * Split the values of version 35.2 and older, that had all themes, wallpaper settings or images in one
	 */
	public function migrate(): void {
		foreach (['themes' => self::THEME, 'wallpapers' => self::WALLPAPERS, 'images' => self::IMAGE] as $key => $type) {
			$position = 0;
			foreach ($this->appConfig->getAppValueArray($key, lazy: true) as $name => $data) {
				$name = $type === self::IMAGE ? (string)$name : mb_strtolower((string)$name);
				$data = $type === self::IMAGE ? ['name' => (string)$data, 'added' => $position++] : $data;
				if (is_array($data) && $this->get($type, $name) === null) {
					$this->set($type, $name, $data);
				}
			}
			$this->appConfig->deleteAppValue($key);
		}
	}

	/**
	 * Domains and ids can be longer than the 64 characters Nextcloud allows
	 */
	private static function getKey(string $type, string $name): string {
		return $type . '_' . hash('xxh128', $name);
	}
}
