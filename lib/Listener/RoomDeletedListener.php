<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Listener;

use OCA\BigBlueButton\Event\RoomDeletedEvent;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Removes the users' favorites and last usage of a deleted room.
 *
 * @template-implements IEventListener<RoomDeletedEvent>
 */
class RoomDeletedListener implements IEventListener {
	public function __construct(
		private UserRoomService $userRoomService,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof RoomDeletedEvent)) {
			return;
		}

		$this->userRoomService->deleteByRoomId($event->getRoom()->getId());
	}
}
