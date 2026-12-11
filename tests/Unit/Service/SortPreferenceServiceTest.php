<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Service;

use OCA\BigBlueButton\Service\SortPreferenceService;
use OCP\Config\IUserConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SortPreferenceServiceTest extends TestCase {
	private IUserConfig&MockObject $userConfig;
	private SortPreferenceService $service;

	public function setUp(): void {
		parent::setUp();

		$this->userConfig = $this->createMock(IUserConfig::class);
		$this->service = new SortPreferenceService($this->userConfig);
	}

	private function mockStored(string $key, string $order): void {
		$this->userConfig->method('getValueString')->willReturnMap([
			['alice', 'bbb', 'manager.sort.key', 'name', false, $key],
			['alice', 'bbb', 'manager.sort.order', 'asc', false, $order],
		]);
	}

	public function testGetStoredSort(): void {
		$this->mockStored('favorite', 'desc');

		$this->assertSame(['key' => 'favorite', 'order' => 'desc'], $this->service->get('alice'));
	}

	public function testGetFallsBackToDefaultForUnknownValues(): void {
		$this->mockStored('welcome', 'random');

		$this->assertSame(['key' => 'name', 'order' => 'asc'], $this->service->get('alice'));
	}

	public function testSetStoresSort(): void {
		$stored = [];
		$this->userConfig->expects($this->exactly(2))
			->method('setValueString')
			->willReturnCallback(function (string $userId, string $app, string $key, string $value) use (&$stored) {
				$stored[$userId . '/' . $app . '/' . $key] = $value;
				return true;
			});

		$this->service->set('alice', 'maxParticipants', 'desc');

		$this->assertSame([
			'alice/bbb/manager.sort.key' => 'maxParticipants',
			'alice/bbb/manager.sort.order' => 'desc',
		], $stored);
	}

	public function testSetRejectsUnknownKey(): void {
		$this->userConfig->expects($this->never())->method('setValueString');
		$this->expectException(\InvalidArgumentException::class);

		$this->service->set('alice', 'password', 'asc');
	}

	public function testSetRejectsUnknownOrder(): void {
		$this->userConfig->expects($this->never())->method('setValueString');
		$this->expectException(\InvalidArgumentException::class);

		$this->service->set('alice', 'name', 'up');
	}
}
