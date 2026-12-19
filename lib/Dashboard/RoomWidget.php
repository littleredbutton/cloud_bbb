<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Dashboard;

use OCA\BigBlueButton\AppInfo\Application;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\Dashboard\IAPIWidgetV2;
use OCP\Dashboard\IButtonWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IOptionWidget;
use OCP\Dashboard\Model\WidgetButton;
use OCP\Dashboard\Model\WidgetItem;
use OCP\Dashboard\Model\WidgetItems;
use OCP\Dashboard\Model\WidgetOptions;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IURLGenerator;

/**
 * Lists the user's top rooms: favorites first, then the other rooms.
 */
class RoomWidget implements IAPIWidgetV2, IIconWidget, IButtonWidget, IOptionWidget {
	public function __construct(
		private IL10N $l10n,
		private IURLGenerator $urlGenerator,
		private IAppConfig $config,
		private UserRoomService $userRoomService,
	) {
	}

	public function getId(): string {
		return Application::ID . '-rooms';
	}

	public function getTitle(): string {
		return $this->l10n->t('BigBlueButton Rooms');
	}

	public function getOrder(): int {
		return 50;
	}

	public function getIconClass(): string {
		return '';
	}

	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::ID, 'app-dark.svg'));
	}

	public function getUrl(): ?string {
		return $this->getRoomsUrl();
	}

	public function load(): void {
	}

	public function getItemsV2(string $userId, ?string $since = null, int $limit = 7): WidgetItems {
		$rooms = UserRoomService::sort($this->userRoomService->findAll($userId));

		$iconUrl = $this->getIconUrl();
		$favoriteIconUrl = $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath('core', 'actions/starred.svg'));
		$items = array_map(fn (array $room): WidgetItem => new WidgetItem(
			$room['name'],
			$room['running'] ? $this->l10n->t('Meeting in progress') : '',
			$this->urlGenerator->linkToRouteAbsolute('bbb.join.index', ['token' => $room['uid']]),
			$iconUrl,
			(string)$room['id'],
			$room['favorite'] ? $favoriteIconUrl : '',
		), array_slice($rooms, 0, $limit));

		// The dashboard only shows the "more" button once the list reaches the
		// limit, so a shorter list gets the link as its last item.
		if ($items !== [] && count($items) < $limit) {
			$items[] = new WidgetItem(
				$this->l10n->t('See all rooms'),
				'',
				$this->getRoomsUrl(),
				$this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath('core', 'actions/more.svg')),
				'all-rooms',
			);
		}

		return new WidgetItems(
			$items,
			$items === [] ? $this->l10n->t('No rooms') : '',
		);
	}

	public function getWidgetButtons(string $userId): array {
		return [
			new WidgetButton(
				WidgetButton::TYPE_MORE,
				$this->getRoomsUrl(),
				$this->l10n->t('See all rooms'),
			),
		];
	}

	public function getWidgetOptions(): WidgetOptions {
		return new WidgetOptions(false);
	}

	/**
	 * Room manager URL: the app page if the app is in the navigation,
	 * otherwise the BBB section of the personal settings.
	 */
	private function getRoomsUrl(): string {
		if ($this->config->getValueBool(Application::ID, 'app.navigation')) {
			return $this->urlGenerator->linkToRouteAbsolute('bbb.page.index');
		}

		return $this->urlGenerator->linkToRouteAbsolute('settings.PersonalSettings.index', ['section' => Application::ID]);
	}
}
