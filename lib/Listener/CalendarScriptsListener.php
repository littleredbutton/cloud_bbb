<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Listener;

use OCA\BigBlueButton\AppInfo\Application;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IAppConfig;
use OCP\Util;

/**
 * Loads the "Select a BBB room" button in the event editor of the Calendar app,
 * for logged-in users only.
 *
 * @template-implements IEventListener<BeforeTemplateRenderedEvent>
 */
class CalendarScriptsListener implements IEventListener {
	public const CALENDAR_APP = 'calendar';

	public function __construct(
		private IAppConfig $config,
		private IInitialState $initialState,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof BeforeTemplateRenderedEvent)
			|| !$event->isLoggedIn()
			|| $event->getResponse()->getApp() !== self::CALENDAR_APP) {
			return;
		}

		if (empty($this->config->getValueString(Application::ID, 'api.url'))
			|| empty($this->config->getValueString(Application::ID, 'api.secret'))) {
			return;
		}

		$this->initialState->provideInitialState('shortener', $this->config->getValueString(Application::ID, 'app.shortener', ''));
		Util::addScript(Application::ID, 'bbb-calendar');
	}
}
