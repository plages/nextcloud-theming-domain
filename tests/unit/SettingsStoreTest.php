<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

class SettingsStoreTest extends TestCase {
	public function testValuesAreIndependent(): void {
		$this->store()->set('theme', 'one.example', ['css' => 'a']);
		$this->store()->set('theme', 'two.example', ['css' => 'b']);
		$this->store()->set('wallpaper', 'one.example', ['mode' => 'none']);
		$this->store()->delete('theme', 'two.example');

		$this->assertSame(['one.example' => ['css' => 'a']], $this->store()->getAll('theme'));
		$this->assertNull($this->store()->get('theme', 'two.example'));
		$this->assertCount(2, $this->stored);
	}

	public function testKeysFitInTheAppConfig(): void {
		$this->store()->set('wallpaper', str_repeat('a', 250) . '.example', []);

		$this->assertLessThanOrEqual(64, strlen((string)array_key_first($this->stored)));
	}

	public function testMigrate(): void {
		$this->stored = [
			'themes' => ['Cloud.Example' => ['variables' => [], 'css' => 'a']],
			'wallpapers' => ['*' => ['mode' => 'none']],
			'images' => ['b.jpg' => 'B', 'a.jpg' => 'A'],
			'delete_data' => true,
		];
		$this->store()->migrate();
		$migrated = $this->stored;
		$this->store()->migrate();

		$this->assertSame($migrated, $this->stored);
		$this->assertCount(5, $this->stored);
		$this->assertSame(['variables' => [], 'css' => 'a'], $this->store()->get('theme', 'cloud.example'));
		$this->assertSame(['mode' => 'none'], $this->store()->get('wallpaper', '*'));
		$this->assertSame(['name' => 'B', 'added' => 0], $this->store()->get('image', 'b.jpg'));
		$this->assertSame(['name' => 'A', 'added' => 1], $this->store()->get('image', 'a.jpg'));
	}
}
