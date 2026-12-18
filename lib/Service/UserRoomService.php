<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Service;

use OCA\BigBlueButton\CircleHelper;
use OCA\BigBlueButton\Db\Room;
use OCA\BigBlueButton\Db\RoomShare;
use OCA\BigBlueButton\Db\UserRoom;
use OCA\BigBlueButton\Db\UserRoomMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\Exception as DBException;
use OCP\IGroupManager;
use OCP\IUserManager;

/**
 * Per-user room state: favorites and last usage.
 *
 * @psalm-type UserRoomData = array{id: int, name: string, uid: string, permission: int|null, favorite: bool, lastUsed: int|null, running: bool, ...}
 */
class UserRoomService {
	public function __construct(
		private UserRoomMapper $mapper,
		private RoomService $roomService,
		private IUserManager $userManager,
		private IGroupManager $groupManager,
		private CircleHelper $circleHelper,
		private ITimeFactory $timeFactory,
	) {
	}

	/**
	 * Rooms the user has access to, with the user's favorite flag and last usage.
	 *
	 * @return list<UserRoomData>
	 */
	public function findAll(string $userId): array {
		$user = $this->userManager->get($userId);
		if ($user === null) {
			return [];
		}

		$groupIds = $this->groupManager->getUserGroupIds($user);
		$circleIds = $this->circleHelper->getCircleIds($userId);

		$userRooms = [];
		foreach ($this->mapper->findByUserId($userId) as $userRoom) {
			$userRooms[$userRoom->getRoomId()] = $userRoom;
		}

		return array_values(array_map(static function (Room $room) use ($userRooms): array {
			$userRoom = $userRooms[$room->getId()] ?? null;

			/** @var UserRoomData */
			return array_merge($room->jsonSerialize(), [
				'favorite' => $userRoom?->getFavorite() ?? false,
				'lastUsed' => $userRoom?->getLastUsed(),
			]);
		}, $this->roomService->findAll($userId, $groupIds, $circleIds)));
	}

	/**
	 * Sort rooms with favorites first, then by last usage (most recent first,
	 * never used last), then by permission level (admin, moderator, user),
	 * then by name.
	 *
	 * @param list<UserRoomData> $rooms
	 * @return list<UserRoomData>
	 */
	public static function sort(array $rooms): array {
		usort($rooms, static function (array $a, array $b): int {
			return ((int)$b['favorite'] <=> (int)$a['favorite'])
				?: (($b['lastUsed'] ?? 0) <=> ($a['lastUsed'] ?? 0))
				?: (($a['permission'] ?? RoomShare::PERMISSION_ADMIN) <=> ($b['permission'] ?? RoomShare::PERMISSION_ADMIN))
				?: strnatcasecmp($a['name'], $b['name']);
		});

		return $rooms;
	}

	public function setFavorite(string $userId, int $roomId, bool $favorite): UserRoom {
		return $this->save($userId, $roomId, static function (UserRoom $userRoom) use ($favorite): void {
			$userRoom->setFavorite($favorite);
		});
	}

	public function markAsUsed(string $userId, int $roomId): UserRoom {
		$now = $this->timeFactory->getTime();

		return $this->save($userId, $roomId, static function (UserRoom $userRoom) use ($now): void {
			$userRoom->setLastUsed($now);
		});
	}

	public function deleteByRoomId(int $roomId): void {
		$this->mapper->deleteByRoomId($roomId);
	}

	public function deleteByUserId(string $userId): void {
		$this->mapper->deleteByUserId($userId);
	}

	/**
	 * Apply a change to the user's room state, creating it if needed.
	 *
	 * @param \Closure(UserRoom): void $change
	 */
	private function save(string $userId, int $roomId, \Closure $change): UserRoom {
		try {
			$userRoom = $this->mapper->findByUserAndRoom($userId, $roomId);
		} catch (DoesNotExistException) {
			$userRoom = new UserRoom();
			$userRoom->setUserId($userId);
			$userRoom->setRoomId($roomId);
			$change($userRoom);

			try {
				return $this->mapper->insert($userRoom);
			} catch (DBException $e) {
				if ($e->getReason() !== DBException::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
					throw $e;
				}

				// Created concurrently by another request
				$userRoom = $this->mapper->findByUserAndRoom($userId, $roomId);
			}
		}

		$change($userRoom);

		return $this->mapper->update($userRoom);
	}
}
