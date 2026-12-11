<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Listener;

use OCA\BigBlueButton\Listener\UserDeletedListener;
use OCA\BigBlueButton\Service\RoomService;
use OCA\BigBlueButton\Service\RoomShareService;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\Activity\IManager as IActivityManager;
use OCP\IUser;
use OCP\User\Events\UserDeletedEvent;
use PHPUnit\Framework\TestCase;

class UserDeletedListenerTest extends TestCase {
	public function testDeletesUserStateOfUser(): void {
		$roomService = $this->createMock(RoomService::class);
		$roomService->method('findByUserId')->willReturn([]);

		$shareService = $this->createMock(RoomShareService::class);
		$shareService->method('findByUserId')->willReturn([]);

		$userRoomService = $this->createMock(UserRoomService::class);
		$userRoomService->expects($this->once())->method('deleteByUserId')->with('alice');

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');

		$listener = new UserDeletedListener(
			$this->createMock(IActivityManager::class),
			$roomService,
			$shareService,
			$userRoomService,
		);

		$listener->handle(new UserDeletedEvent($user));
	}
}
