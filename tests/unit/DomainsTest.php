<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

class DomainsTest extends TestCase {
	public function testGetAll(): void {
		$this->system = [
			'trusted_domains' => ['one.example', '*.example', 'two.example:8443'],
			'theming_domain' => ['one.example' => [], 'three.example' => []],
		];

		$this->assertSame(['*', 'one.example', 'two.example:8443', 'three.example'], $this->domains()->getAll());
	}

	public function testValidate(): void {
		$this->system = ['trusted_domains' => ['one.example']];

		$this->domains()->validate('*');
		$this->domains()->validate('one.example');
		$this->expectException(\InvalidArgumentException::class);
		$this->domains()->validate('other.example');
	}
}
