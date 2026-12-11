<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Controller;

use OCA\BigBlueButton\Controller\PreferenceController;
use OCA\BigBlueButton\Service\SortPreferenceService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PreferenceControllerTest extends TestCase {
	private SortPreferenceService&MockObject $sortPreference;
	private PreferenceController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->sortPreference = $this->createMock(SortPreferenceService::class);
		$this->controller = new PreferenceController('bbb', $this->createMock(IRequest::class), $this->sortPreference, 'alice');
	}

	public function testSetSort(): void {
		$this->sortPreference->expects($this->once())->method('set')->with('alice', 'favorite', 'desc');

		$response = $this->controller->setSort('favorite', 'desc');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['key' => 'favorite', 'order' => 'desc'], $response->getData());
	}

	public function testSetSortRejectsInvalidValues(): void {
		$this->sortPreference->method('set')->willThrowException(new \InvalidArgumentException('Unknown sort key or order'));

		$this->assertSame(Http::STATUS_BAD_REQUEST, $this->controller->setSort('password', 'asc')->getStatus());
	}
}
