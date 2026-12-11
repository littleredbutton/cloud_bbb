<?php

namespace OCA\BigBlueButton\Listener;

use OCA\BigBlueButton\Service\RoomService;
use OCA\BigBlueButton\Service\RoomShareService;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\Activity\IManager as IActivityManager;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;

/**
 * @template-implements IEventListener<UserDeletedEvent>
 */
class UserDeletedListener implements IEventListener {
	/** @var IActivityManager */
	private $activityManager;

	/** @var RoomService */
	private $roomService;

	/** @var RoomShareService */
	private $shareService;

	/** @var UserRoomService */
	private $userRoomService;

	public function __construct(
		IActivityManager $activityManager,
		RoomService $roomService,
		RoomShareService $shareService,
		UserRoomService $userRoomService) {
		$this->activityManager = $activityManager;
		$this->roomService = $roomService;
		$this->shareService = $shareService;
		$this->userRoomService = $userRoomService;
	}

	public function handle(Event $event): void {
		if (!($event instanceof UserDeletedEvent)) {
			return;
		}

		$userId = $event->getUser()->getUID();
		$rooms = $this->roomService->findByUserId($userId);

		$this->deleteSharesByUserId($userId);
		$this->userRoomService->deleteByUserId($userId);

		foreach ($rooms as $room) {
			$this->deleteSharesByRoomId($room->getId());

			$this->roomService->delete($room->getId());
		}
	}

	private function deleteSharesByRoomId(string $roomId): void {
		$shares = $this->shareService->findAll($roomId);

		foreach ($shares as $share) {
			$this->shareService->delete($share->getId());
		}
	}

	private function deleteSharesByUserId(string $userId): void {
		$shares = $this->shareService->findByUserId($userId);

		foreach ($shares as $share) {
			$this->shareService->delete($share->getId());
		}
	}
}
