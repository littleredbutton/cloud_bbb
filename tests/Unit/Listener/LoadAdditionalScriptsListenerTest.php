<?php

declare(strict_types=1);

namespace OCA\BigBlueButton\Tests\Listener;

use OCA\BigBlueButton\Listener\LoadAdditionalScriptsListener;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCP\EventDispatcher\Event;
use OCP\Util;
use PHPUnit\Framework\TestCase;

class LoadAdditionalScriptsListenerTest extends TestCase {
	private LoadAdditionalScriptsListener $listener;

	public function setUp(): void {
		parent::setUp();

		$this->resetScripts();
		$this->listener = new LoadAdditionalScriptsListener();
	}

	public function tearDown(): void {
		$this->resetScripts();

		parent::tearDown();
	}

	private function resetScripts(): void {
		(new \ReflectionProperty(Util::class, 'scripts'))->setValue(null, []);
		(new \ReflectionProperty(Util::class, 'scriptDeps'))->setValue(null, []);
	}

	public function testFileActionIsLoadedInFilesApp(): void {
		$this->listener->handle(new LoadAdditionalScriptsEvent());

		$this->assertContains('bbb/js/bbb-filelist', Util::getScripts());
	}

	public function testOtherEventsAreIgnored(): void {
		$this->listener->handle(new Event());

		$this->assertNotContains('bbb/js/bbb-filelist', Util::getScripts());
	}
}
