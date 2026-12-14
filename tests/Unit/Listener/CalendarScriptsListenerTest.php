<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Listener;

use OCA\BigBlueButton\Listener\CalendarScriptsListener;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\IAppConfig;
use OCP\Util;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CalendarScriptsListenerTest extends TestCase {
	private const SCRIPT = 'bbb/js/bbb-calendar';

	private IAppConfig&MockObject $config;
	private IInitialState&MockObject $initialState;
	private CalendarScriptsListener $listener;

	public function setUp(): void {
		parent::setUp();

		$this->resetScripts();
		$this->config = $this->createMock(IAppConfig::class);
		$this->initialState = $this->createMock(IInitialState::class);
		$this->listener = new CalendarScriptsListener($this->config, $this->initialState);
	}

	public function tearDown(): void {
		$this->resetScripts();

		parent::tearDown();
	}

	private function resetScripts(): void {
		(new \ReflectionProperty(Util::class, 'scripts'))->setValue(null, []);
		(new \ReflectionProperty(Util::class, 'scriptDeps'))->setValue(null, []);
	}

	private function configure(string $url, string $secret, string $shortener = ''): void {
		$this->config->method('getValueString')->willReturnMap([
			['bbb', 'api.url', '', false, $url],
			['bbb', 'api.secret', '', false, $secret],
			['bbb', 'app.shortener', '', false, $shortener],
		]);
	}

	private function event(string $app, bool $loggedIn = true): BeforeTemplateRenderedEvent {
		return new BeforeTemplateRenderedEvent($loggedIn, new TemplateResponse($app, 'main'));
	}

	public function testScriptIsLoadedInCalendar(): void {
		$this->configure('https://bbb.example.org/', 'secret', 'https://s.example.org/{token}');
		$this->initialState->expects($this->once())
			->method('provideInitialState')
			->with('shortener', 'https://s.example.org/{token}');

		$this->listener->handle($this->event('calendar'));

		$this->assertContains(self::SCRIPT, Util::getScripts());
	}

	public function testScriptIsNotLoadedInOtherApps(): void {
		$this->configure('https://bbb.example.org/', 'secret');
		$this->initialState->expects($this->never())->method('provideInitialState');

		$this->listener->handle($this->event('files'));

		$this->assertNotContains(self::SCRIPT, Util::getScripts());
	}

	public function testScriptIsNotLoadedForGuests(): void {
		$this->configure('https://bbb.example.org/', 'secret');

		$this->listener->handle($this->event('calendar', false));

		$this->assertNotContains(self::SCRIPT, Util::getScripts());
	}

	public function testScriptIsNotLoadedWithoutServerConfiguration(): void {
		$this->configure('', '');

		$this->listener->handle($this->event('calendar'));

		$this->assertNotContains(self::SCRIPT, Util::getScripts());
	}

	public function testOtherEventsAreIgnored(): void {
		$this->config->expects($this->never())->method('getValueString');

		$this->listener->handle(new Event());

		$this->assertNotContains(self::SCRIPT, Util::getScripts());
	}
}
