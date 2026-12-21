<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\ThemeService;
use PHPUnit\Framework\Attributes\DataProvider;

class ThemeServiceTest extends TestCase {
	private ThemeService $service;

	protected function setUp(): void {
		$this->system = ['trusted_domains' => ['one.example', 'two.example', 'three.example']];
		$this->service = new ThemeService($this->appConfig(), $this->config(), $this->domains());
	}

	public function testNoTheme(): void {
		$this->assertSame('', $this->service->getCss('one.example'));
	}

	public function testSettings(): void {
		$this->service->setSettings('one.example', ['--color-primary-element' => ' #aa0011 '], '#header { color: red; }');

		$this->assertSame(":root {\n\t--color-primary-element: #aa0011;\n}\n\n#header { color: red; }", $this->service->getCss('one.example'));
	}

	public function testTheFileWins(): void {
		$this->service->setSettings('one.example', ['--a' => '1', '--b' => '2'], '');
		$this->system['theming_domain'] = ['one.example' => ['variables' => ['--b' => '3']]];

		$this->assertSame(":root {\n\t--a: 1;\n\t--b: 3;\n}\n", $this->service->getCss('one.example'));
	}

	public function testOtherDomains(): void {
		$this->service->setSettings('*', ['--a' => 'others'], '');
		$this->service->setSettings('one.example', ['--a' => 'one'], '');
		$this->system['theming_domain'] = ['two.example' => ['variables' => ['--a' => 'two']]];

		$this->assertStringContainsString('--a: one;', $this->service->getCss('one.example'));
		$this->assertStringContainsString('--a: two;', $this->service->getCss('two.example'));
		$this->assertStringContainsString('--a: others;', $this->service->getCss('three.example'));
	}

	public function testEmptySettingsAreRemoved(): void {
		$this->service->setSettings('*', ['--a' => 'others'], '');
		$this->service->setSettings('one.example', ['--a' => 'one'], '');
		$this->service->setSettings('one.example', [], ' ');

		$this->assertStringContainsString('--a: others;', $this->service->getCss('one.example'));
	}

	public static function invalidSettings(): array {
		return [
			'unknown domain' => ['other.example', ['--a' => '1'], ''],
			'name without dashes' => ['one.example', ['color' => 'red'], ''],
			'name with a space' => ['one.example', ['--a b' => 'red'], ''],
			'empty value' => ['one.example', ['--a' => ' '], ''],
			'value that ends the declaration' => ['one.example', ['--a' => 'red; color: blue'], ''],
			'value that ends the rule' => ['one.example', ['--a' => 'red } body {'], ''],
			'long CSS' => ['one.example', [], str_repeat('a', 100001)],
		];
	}

	#[DataProvider('invalidSettings')]
	public function testInvalidSettings(string $domain, array $variables, string $css): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->service->setSettings($domain, $variables, $css);
	}
}
