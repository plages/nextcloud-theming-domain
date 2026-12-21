<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\Domains;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;
use OCP\IRequest;

abstract class TestCase extends \PHPUnit\Framework\TestCase {
	/** @var array<string, array> app config, key => value */
	protected array $stored = [];
	protected array $system = [];

	protected function appConfig(): IAppConfig {
		$appConfig = $this->createStub(IAppConfig::class);
		$appConfig->method('getAppValueArray')->willReturnCallback(fn (string $key): array => $this->stored[$key] ?? []);
		$appConfig->method('setAppValueArray')->willReturnCallback(function (string $key, array $value): bool {
			$this->stored[$key] = $value;
			return true;
		});

		return $appConfig;
	}

	protected function config(): IConfig {
		$config = $this->createStub(IConfig::class);
		$config->method('getSystemValue')->willReturnCallback(fn (string $key, mixed $default = ''): mixed => $this->system[$key] ?? $default);

		return $config;
	}

	protected function domains(): Domains {
		return new Domains($this->createStub(IRequest::class), $this->config());
	}
}
