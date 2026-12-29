<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Migration;

use OCA\ThemingDomain\Service\ThemeService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Saves the CSS files in the folder of the app from the next update
 */
class ImportCssFiles implements IRepairStep {
	public function __construct(
		private readonly ThemeService $themeService,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Copy the CSS files of theming.domain.config.php';
	}

	#[\Override]
	public function run(IOutput $output): void {
		foreach ($this->themeService->importCssFiles() as $path) {
			$output->warning("Could not copy $path. Move it to the config folder before the next update.");
		}
	}
}
