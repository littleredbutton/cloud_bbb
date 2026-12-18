<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Service;

use OCA\BigBlueButton\CircleHelper;
use OCA\BigBlueButton\Db\Room;
use OCA\BigBlueButton\Db\RoomShare;
use OCA\BigBlueButton\Db\UserRoom;
use OCA\BigBlueButton\Db\UserRoomMapper;
use OCA\BigBlueButton\Service\RoomService;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\Exception as DBException;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UserRoomServiceTest extends TestCase {
	private UserRoomMapper&MockObject $mapper;
	private RoomService&MockObject $roomService;
	private IUserManager&MockObject $userManager;
	private IGroupManager&MockObject $groupManager;
	private CircleHelper&MockObject $circleHelper;
	private ITimeFactory&MockObject $timeFactory;
	private UserRoomService $service;

	public function setUp(): void {
		parent::setUp();

		$this->mapper = $this->createMock(UserRoomMapper::class);
		$this->roomService = $this->createMock(RoomService::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->circleHelper = $this->createMock(CircleHelper::class);
		$this->timeFactory = $this->createMock(ITimeFactory::class);

		$this->service = new UserRoomService(
			$this->mapper,
			$this->roomService,
			$this->userManager,
			$this->groupManager,
			$this->circleHelper,
			$this->timeFactory,
		);
	}

	private function createRoom(int $id, string $name): Room {
		$room = new Room();
		$room->setId($id);
		$room->setName($name);
		$room->setUid('uid-' . $id);

		return $room;
	}

	private function createUserRoom(int $roomId, bool $favorite, ?int $lastUsed = null): UserRoom {
		$userRoom = new UserRoom();
		$userRoom->setUserId('alice');
		$userRoom->setRoomId($roomId);
		$userRoom->setFavorite($favorite);
		$userRoom->setLastUsed($lastUsed);

		return $userRoom;
	}

	public function testFindAllAddsUserState(): void {
		$user = $this->createMock(IUser::class);
		$this->userManager->method('get')->with('alice')->willReturn($user);
		$this->groupManager->method('getUserGroupIds')->with($user)->willReturn(['group']);
		$this->circleHelper->method('getCircleIds')->with('alice')->willReturn(['circle']);
		$this->roomService->expects($this->once())
			->method('findAll')
			->with('alice', ['group'], ['circle'])
			->willReturn([$this->createRoom(1, 'One'), $this->createRoom(2, 'Two')]);
		$this->mapper->method('findByUserId')->with('alice')->willReturn([$this->createUserRoom(2, true, 1765440000)]);

		$rooms = $this->service->findAll('alice');

		$this->assertCount(2, $rooms);
		$this->assertSame(1, $rooms[0]['id']);
		$this->assertFalse($rooms[0]['favorite']);
		$this->assertNull($rooms[0]['lastUsed']);
		$this->assertSame(2, $rooms[1]['id']);
		$this->assertTrue($rooms[1]['favorite']);
		$this->assertSame(1765440000, $rooms[1]['lastUsed']);
	}

	public function testFindAllForUnknownUser(): void {
		$this->userManager->method('get')->willReturn(null);
		$this->roomService->expects($this->never())->method('findAll');

		$this->assertSame([], $this->service->findAll('ghost'));
	}

	public function testSortByFavoriteThenLastUsageThenPermissionThenName(): void {
		$room = static fn (string $name, bool $favorite, ?int $lastUsed, ?int $permission) => [
			'id' => 0,
			'uid' => $name,
			'name' => $name,
			'permission' => $permission,
			'favorite' => $favorite,
			'lastUsed' => $lastUsed,
			'running' => false,
		];

		$sorted = UserRoomService::sort([
			$room('user b', false, null, RoomShare::PERMISSION_USER),
			$room('moderator', false, null, RoomShare::PERMISSION_MODERATOR),
			$room('favorite never used', true, null, RoomShare::PERMISSION_ADMIN),
			$room('used yesterday', false, 1765353600, RoomShare::PERMISSION_USER),
			$room('User a', false, null, RoomShare::PERMISSION_USER),
			$room('favorite used today', true, 1765440000, RoomShare::PERMISSION_USER),
			$room('owner', false, null, null),
			$room('used today', false, 1765440000, RoomShare::PERMISSION_USER),
			$room('favorite used yesterday', true, 1765353600, RoomShare::PERMISSION_ADMIN),
		]);

		$this->assertSame(
			[
				'favorite used today',
				'favorite used yesterday',
				'favorite never used',
				'used today',
				'used yesterday',
				'owner',
				'moderator',
				'User a',
				'user b',
			],
			array_column($sorted, 'name'),
		);
	}

	public function testSetFavoriteCreatesState(): void {
		$this->mapper->method('findByUserAndRoom')->willThrowException(new DoesNotExistException(''));
		$this->mapper->expects($this->once())
			->method('insert')
			->with($this->callback(fn (UserRoom $userRoom) => $userRoom->getUserId() === 'alice'
				&& $userRoom->getRoomId() === 3
				&& $userRoom->getFavorite() === true))
			->willReturnArgument(0);
		$this->mapper->expects($this->never())->method('update');

		$this->assertTrue($this->service->setFavorite('alice', 3, true)->getFavorite());
	}

	public function testSetFavoriteUpdatesState(): void {
		$userRoom = $this->createUserRoom(3, true, 1765440000);
		$this->mapper->method('findByUserAndRoom')->with('alice', 3)->willReturn($userRoom);
		$this->mapper->expects($this->never())->method('insert');
		$this->mapper->expects($this->once())->method('update')->with($userRoom)->willReturnArgument(0);

		$result = $this->service->setFavorite('alice', 3, false);

		$this->assertFalse($result->getFavorite());
		$this->assertSame(1765440000, $result->getLastUsed());
	}

	public function testSetFavoriteRetriesAfterConcurrentInsert(): void {
		$existing = $this->createUserRoom(3, false);
		$this->mapper->method('findByUserAndRoom')
			->willReturnOnConsecutiveCalls($this->throwException(new DoesNotExistException('')), $existing);
		$duplicate = $this->createMock(DBException::class);
		$duplicate->method('getReason')->willReturn(DBException::REASON_UNIQUE_CONSTRAINT_VIOLATION);
		$this->mapper->method('insert')->willThrowException($duplicate);
		$this->mapper->expects($this->once())->method('update')->with($existing)->willReturnArgument(0);

		$this->assertTrue($this->service->setFavorite('alice', 3, true)->getFavorite());
	}

	public function testMarkAsUsedStoresCurrentTime(): void {
		$userRoom = $this->createUserRoom(3, true);
		$this->timeFactory->method('getTime')->willReturn(1765440000);
		$this->mapper->method('findByUserAndRoom')->willReturn($userRoom);
		$this->mapper->expects($this->once())->method('update')->with($userRoom)->willReturnArgument(0);

		$result = $this->service->markAsUsed('alice', 3);

		$this->assertSame(1765440000, $result->getLastUsed());
		$this->assertTrue($result->getFavorite());
	}

	public function testDeleteByRoomId(): void {
		$this->mapper->expects($this->once())->method('deleteByRoomId')->with(3);

		$this->service->deleteByRoomId(3);
	}

	public function testDeleteByUserId(): void {
		$this->mapper->expects($this->once())->method('deleteByUserId')->with('alice');

		$this->service->deleteByUserId('alice');
	}
}
