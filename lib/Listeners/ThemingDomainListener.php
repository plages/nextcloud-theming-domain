<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Listeners;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\Service\Domains;
use OCA\ThemingDomain\Service\ThemeService;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * @template-implements IEventListener<BeforeLoginTemplateRenderedEvent|BeforeTemplateRenderedEvent>
 */
class ThemingDomainListener implements IEventListener {
	public function __construct(
		private readonly Domains $domains,
		private readonly ThemeService $themeService,
		private readonly IURLGenerator $urlGenerator,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof BeforeTemplateRenderedEvent && !$event instanceof BeforeLoginTemplateRenderedEvent) {
			return;
		}

		$css = $this->themeService->getCss($this->domains->getCurrent());
		if ($css === '') {
			return;
		}

		// The name changes with the content, so browsers get changes at once
		Util::addHeader('link', [
			'rel' => 'stylesheet',
			'href' => $this->urlGenerator->linkToRoute(
				Application::APP_ID . '.ThemingDomain.getStylesheet',
				['name' => md5($css)],
			),
		]);
	}
}
