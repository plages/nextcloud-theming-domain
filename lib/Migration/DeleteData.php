<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Migration;

use OCA\ThemingDomain\Service\DataCleaner;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Runs when the app is disabled or removed
 */
class DeleteData implements IRepairStep {
	public function __construct(
		private readonly DataCleaner $dataCleaner,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Delete the settings and wallpapers of Domain Theming if the administrator chose to';
	}

	#[\Override]
	public function run(IOutput $output): void {
		if ($this->dataCleaner->clean()) {
			$output->info('Settings and wallpapers deleted');
		}
	}
}
