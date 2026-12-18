<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Controller;

use OCA\BigBlueButton\Controller\RoomController;
use OCA\BigBlueButton\Db\Room;
use OCA\BigBlueButton\Db\UserRoom;
use OCA\BigBlueButton\Permission;
use OCA\BigBlueButton\Service\RoomNotFound;
use OCA\BigBlueButton\Service\RoomService;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RoomControllerTest extends TestCase {
	private RoomService&MockObject $service;
	private UserRoomService&MockObject $userRoomService;
	private Permission&MockObject $permission;
	private RoomController $controller;

	public function setUp(): void {
		parent::setUp();

		$this->service = $this->createMock(RoomService::class);
		$this->userRoomService = $this->createMock(UserRoomService::class);
		$this->permission = $this->createMock(Permission::class);

		$this->controller = new RoomController(
			'bbb',
			$this->createMock(IRequest::class),
			$this->service,
			$this->userRoomService,
			$this->permission,
			'alice',
		);
	}

	private function createRoom(int $id): Room {
		$room = new Room();
		$room->setId($id);

		return $room;
	}

	public function testIndexReturnsRoomsWithUserState(): void {
		$rooms = [['id' => 1, 'favorite' => true]];
		$this->userRoomService->expects($this->once())->method('findAll')->with('alice')->willReturn($rooms);

		$this->assertSame($rooms, $this->controller->index()->getData());
	}

	public function testFavorite(): void {
		$room = $this->createRoom(3);
		$this->service->method('find')->with(3)->willReturn($room);
		$this->permission->method('isUser')->with($room, 'alice')->willReturn(true);

		$userRoom = new UserRoom();
		$userRoom->setFavorite(true);
		$this->userRoomService->expects($this->once())
			->method('setFavorite')
			->with('alice', 3, true)
			->willReturn($userRoom);

		$response = $this->controller->favorite(3, true);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['favorite' => true], $response->getData());
	}

	public function testFavoriteRequiresAccessToRoom(): void {
		$room = $this->createRoom(3);
		$this->service->method('find')->willReturn($room);
		$this->permission->method('isUser')->with($room, 'alice')->willReturn(false);
		$this->userRoomService->expects($this->never())->method('setFavorite');

		$this->assertSame(Http::STATUS_FORBIDDEN, $this->controller->favorite(3, true)->getStatus());
	}

	public function testFavoriteOfUnknownRoom(): void {
		$this->service->method('find')->willThrowException(new RoomNotFound('not found'));
		$this->userRoomService->expects($this->never())->method('setFavorite');

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->favorite(3, true)->getStatus());
	}
}
