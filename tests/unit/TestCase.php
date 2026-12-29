<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\Domains;
use OCA\ThemingDomain\Service\SettingsStore;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;

abstract class TestCase extends \PHPUnit\Framework\TestCase {
	/** @var array<string, mixed> app config, key => value */
	protected array $stored = [];
	protected array $system = [];

	protected function appConfig(): IAppConfig {
		$appConfig = $this->createStub(IAppConfig::class);
		$appConfig->method('getAppValueArray')->willReturnCallback(fn (string $key): array => $this->stored[$key] ?? []);
		$appConfig->method('setAppValueArray')->willReturnCallback(function (string $key, array $value): bool {
			$this->stored[$key] = $value;
			return true;
		});

		$appConfig->method('getAppValueBool')->willReturnCallback(fn (string $key): bool => $this->stored[$key] ?? false);
		$appConfig->method('setAppValueBool')->willReturnCallback(function (string $key, bool $value): bool {
			$this->stored[$key] = $value;
			return true;
		});
		$appConfig->method('getAppKeys')->willReturnCallback(fn (): array => array_keys($this->stored));
		$appConfig->method('deleteAppValue')->willReturnCallback(function (string $key): void {
			unset($this->stored[$key]);
		});

		return $appConfig;
	}

	protected function config(): IConfig {
		$config = $this->createStub(IConfig::class);
		$config->method('getSystemValue')->willReturnCallback(fn (string $key, mixed $default = ''): mixed => $this->system[$key] ?? $default);

		$config->method('getSystemValueBool')->willReturnCallback(fn (string $key, bool $default = false): bool => $this->system[$key] ?? $default);

		return $config;
	}

	protected function l10n(): IL10N {
		$l10n = $this->createStub(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array|string $parameters = []): string => vsprintf($text, (array)$parameters));

		return $l10n;
	}

	protected function domains(): Domains {
		return new Domains($this->createStub(IRequest::class), $this->config(), $this->l10n());
	}

	protected function store(): SettingsStore {
		return new SettingsStore($this->appConfig());
	}
}
