<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCA\ThemingDomain\AppInfo\Application;
use OCP\IConfig;
use OCP\IRequest;

/**
 * The domains that can be themed
 */
class Domains {
	/** Settings for all domains without their own */
	public const OTHERS = '*';

	public function __construct(
		private readonly IRequest $request,
		private readonly IConfig $config,
	) {
	}

	/**
	 * Get the domain of the current request
	 */
	public function getCurrent(): string {
		return $this->request->getServerHost();
	}

	/**
	 * Get all domains that can have their own settings, starting with OTHERS
	 *
	 * Domains with a wildcard are left out, they can be added to the config file.
	 *
	 * @return list<string>
	 */
	public function getAll(): array {
		$trusted = (array)$this->config->getSystemValue('trusted_domains', []);
		$themed = array_keys((array)$this->config->getSystemValue(Application::APP_ID, []));

		$domains = array_filter(
			array_map(strval(...), [...array_values($trusted), ...$themed]),
			static fn (string $domain): bool => $domain !== '' && !str_contains($domain, '*'),
		);

		return [self::OTHERS, ...array_values(array_unique($domains))];
	}

	/**
	 * @throws \InvalidArgumentException if the domain cannot have settings
	 */
	public function validate(string $domain): void {
		if (!in_array($domain, $this->getAll(), true)) {
			throw new \InvalidArgumentException('Unknown domain');
		}
	}
}
