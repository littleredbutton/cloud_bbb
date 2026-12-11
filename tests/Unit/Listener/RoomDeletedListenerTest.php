<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Listener;

use OCA\BigBlueButton\Db\Room;
use OCA\BigBlueButton\Event\RoomCreatedEvent;
use OCA\BigBlueButton\Event\RoomDeletedEvent;
use OCA\BigBlueButton\Listener\RoomDeletedListener;
use OCA\BigBlueButton\Service\UserRoomService;
use PHPUnit\Framework\TestCase;

class RoomDeletedListenerTest extends TestCase {
	private function createRoom(): Room {
		$room = new Room();
		$room->setId(3);

		return $room;
	}

	public function testDeletesUserStateOfRoom(): void {
		$userRoomService = $this->createMock(UserRoomService::class);
		$userRoomService->expects($this->once())->method('deleteByRoomId')->with(3);

		(new RoomDeletedListener($userRoomService))->handle(new RoomDeletedEvent($this->createRoom()));
	}

	public function testIgnoresOtherEvents(): void {
		$userRoomService = $this->createMock(UserRoomService::class);
		$userRoomService->expects($this->never())->method('deleteByRoomId');

		(new RoomDeletedListener($userRoomService))->handle(new RoomCreatedEvent($this->createRoom()));
	}
}
