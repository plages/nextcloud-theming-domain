<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;

/**
 * Deletes the settings and wallpapers when the app is disabled or removed, if the administrator wants that
 *
 * Nextcloud does not tell apps whether they are being removed or only disabled,
 * so without this choice everybody who disables the app for a moment would lose everything.
 */
class DataCleaner {
	private const CONFIG_KEY = 'delete_data';
	/** Values of Nextcloud itself */
	private const KEEP = ['enabled', 'installed_version', 'types'];

	public function __construct(
		private readonly IAppConfig $appConfig,
		private readonly IConfig $config,
		private readonly ImageLibrary $library,
	) {
	}

	public function isEnabled(): bool {
		return $this->appConfig->getAppValueBool(self::CONFIG_KEY, lazy: true);
	}

	public function setEnabled(bool $enabled): void {
		$this->appConfig->setAppValueBool(self::CONFIG_KEY, $enabled, lazy: true);
	}

	/**
	 * @return bool whether everything was deleted
	 */
	public function clean(): bool {
		// Upgrades of Nextcloud disable incompatible apps, these must keep their data
		if (!$this->isEnabled() || $this->config->getSystemValueBool('maintenance')) {
			return false;
		}

		$this->library->deleteAllFiles();
		foreach (array_diff($this->appConfig->getAppKeys(), self::KEEP) as $key) {
			$this->appConfig->deleteAppValue($key);
		}

		return true;
	}
}
