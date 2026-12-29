<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\ImageLibrary;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\Attributes\DataProvider;

class WallpaperServiceTest extends TestCase {
	private WallpaperService $service;

	protected function setUp(): void {
		$this->system = ['trusted_domains' => ['one.example', 'two.example']];

		$library = $this->createStub(ImageLibrary::class);
		$library->method('getIds')->willReturn(['a.jpg', 'b.jpg', 'c.jpg']);

		$time = $this->createStub(ITimeFactory::class);
		$time->method('getTime')->willReturn(100000);

		$this->service = new WallpaperService($this->store(), $this->domains(), $library, $time, $this->l10n());
	}

	public function testNothingByDefault(): void {
		$this->assertNull($this->service->getCurrent('one.example', false));
		$this->assertNull($this->service->getCurrent('*', false));
	}

	public function testDomainsUseOtherDomainsByDefault(): void {
		$this->service->setSettings('*', 'selection', ['c.jpg'], '', 60);

		$this->assertSame(['image' => 'c.jpg', 'validFor' => 0], $this->service->getCurrent('one.example', false));
	}

	public function testDomainsAreIndependent(): void {
		$this->service->setSettings('*', 'selection', ['c.jpg'], '', 60);
		$this->service->setSettings('one.example', 'selection', ['a.jpg'], '', 60);
		$this->service->setSettings('two.example', 'none', [], '', 60);

		$this->assertSame(['image' => 'a.jpg', 'validFor' => 0], $this->service->getCurrent('one.example', false));
		$this->assertSame(['image' => null, 'validFor' => 0], $this->service->getCurrent('two.example', false));
	}

	public function testRotationAndGuestImage(): void {
		$this->service->setSettings('one.example', 'selection', ['a.jpg', 'b.jpg'], 'c.jpg', 60);

		$this->assertSame(['image' => 'c.jpg', 'validFor' => 0], $this->service->getCurrent('one.example', true));
		$current = $this->service->getCurrent('one.example', false);
		$this->assertContains($current['image'], ['a.jpg', 'b.jpg']);
		$this->assertSame(20, $current['validFor']);
	}

	public function testEmptySelectionUsesOtherDomains(): void {
		$this->service->setSettings('*', 'none', [], '', 60);
		$this->service->setSettings('one.example', 'selection', [], '', 60);

		$this->assertSame(['image' => null, 'validFor' => 0], $this->service->getCurrent('one.example', false));
	}

	public function testDeletedImagesAreIgnored(): void {
		$this->store()->set('wallpaper', 'one.example', ['mode' => 'selection', 'images' => ['deleted.jpg'], 'guestImage' => 'deleted.jpg', 'interval' => 60]);

		$this->assertNull($this->service->getCurrent('one.example', true));
		$this->assertSame(['mode' => 'selection', 'images' => [], 'guestImage' => '', 'interval' => 60], $this->service->getSettings('one.example'));
	}

	public function testSettingsOfVersion351(): void {
		$this->store()->set('wallpaper', 'one.example', ['mode' => 'global', 'images' => [], 'guestImage' => '', 'interval' => 0]);

		$this->assertSame(['mode' => 'default', 'images' => [], 'guestImage' => '', 'interval' => 10], $this->service->getSettings('one.example'));
	}

	public function testUnknownImagesAreNotSaved(): void {
		$this->service->setSettings('one.example', 'selection', ['a.jpg', '../config.php'], 'deleted.jpg', 60);

		$this->assertSame(['a.jpg'], $this->store()->get('wallpaper', 'one.example')['images']);
		$this->assertSame('', $this->store()->get('wallpaper', 'one.example')['guestImage']);
	}

	public static function invalidSettings(): array {
		return [
			'unknown domain' => ['other.example', 'selection', 60],
			'unknown mode' => ['one.example', 'global', 60],
			'short interval' => ['one.example', 'selection', 9],
			'long interval' => ['one.example', 'selection', 604801],
		];
	}

	#[DataProvider('invalidSettings')]
	public function testInvalidSettings(string $domain, string $mode, int $interval): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->service->setSettings($domain, $mode, [], '', $interval);
	}
}
