<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Migration;

use OCA\ThemingDomain\Service\Importer;
use OCP\AppFramework\Services\IAppConfig;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Takes over the wallpapers of the Rotating Wallpapers app, once
 */
class ImportRotatingWallpapers implements IRepairStep {
	private const DONE_KEY = 'rotating_wallpapers_imported';

	public function __construct(
		private readonly Importer $importer,
		private readonly IAppConfig $appConfig,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Import the wallpapers of Rotating Wallpapers';
	}

	#[\Override]
	public function run(IOutput $output): void {
		if ($this->appConfig->getAppValueBool(self::DONE_KEY)) {
			return;
		}

		$this->importer->importAll();
		$this->appConfig->setAppValueBool(self::DONE_KEY, true);
	}
}
