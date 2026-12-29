<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\DataCleaner;
use OCA\ThemingDomain\Service\ImageLibrary;

class DataCleanerTest extends TestCase {
	private const DATA = ['enabled' => 'no', 'installed_version' => '1.0.0', 'types' => '', 'themes' => ['*' => []], 'wallpapers' => []];

	private function cleaner(int $deletions): DataCleaner {
		$library = $this->createMock(ImageLibrary::class);
		$library->expects($this->exactly($deletions))->method('deleteAllFiles');

		return new DataCleaner($this->appConfig(), $this->config(), $library);
	}

	public function testKeepsDataByDefault(): void {
		$this->stored = self::DATA;

		$this->assertFalse($this->cleaner(0)->clean());
		$this->assertSame(self::DATA, $this->stored);
	}

	public function testDeletesDataIfEnabled(): void {
		$this->stored = self::DATA;
		$cleaner = $this->cleaner(1);
		$cleaner->setEnabled(true);

		$this->assertTrue($cleaner->clean());
		$this->assertSame(['enabled', 'installed_version', 'types'], array_keys($this->stored));
	}

	public function testUpgradesKeepData(): void {
		$this->stored = self::DATA;
		$this->system['maintenance'] = true;
		$cleaner = $this->cleaner(0);
		$cleaner->setEnabled(true);

		$this->assertFalse($cleaner->clean());
		$this->assertArrayHasKey('themes', $this->stored);
	}
}
