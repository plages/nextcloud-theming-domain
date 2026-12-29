<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Migration;

use OCA\ThemingDomain\Service\SettingsStore;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Converts the settings of version 35.2 and older
 */
class SplitSettings implements IRepairStep {
	public function __construct(
		private readonly SettingsStore $store,
	) {
	}

	#[\Override]
	public function getName(): string {
		return 'Convert the settings of Domain Theming';
	}

	#[\Override]
	public function run(IOutput $output): void {
		$this->store->migrate();
	}
}
