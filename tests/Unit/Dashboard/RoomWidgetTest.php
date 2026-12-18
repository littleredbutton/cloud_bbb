<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Tests\Dashboard;

use OCA\BigBlueButton\Dashboard\RoomWidget;
use OCA\BigBlueButton\Db\RoomShare;
use OCA\BigBlueButton\Service\UserRoomService;
use OCP\Dashboard\Model\WidgetButton;
use OCP\Dashboard\Model\WidgetItem;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RoomWidgetTest extends TestCase {
	private IAppConfig&MockObject $config;
	private UserRoomService&MockObject $userRoomService;
	private RoomWidget $widget;

	public function setUp(): void {
		parent::setUp();

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);

		$urlGenerator = $this->createMock(IURLGenerator::class);
		$urlGenerator->method('linkToRouteAbsolute')->willReturnCallback(
			static fn (string $route, array $params = []) => $route . ($params === [] ? '' : '?' . http_build_query($params))
		);
		$urlGenerator->method('imagePath')->willReturnCallback(
			static fn (string $app, string $image) => $app === 'core' ? '/core/img/' . $image : '/apps/' . $app . '/img/' . $image
		);
		$urlGenerator->method('getAbsoluteURL')->willReturnCallback(static fn (string $url) => 'https://nc.example' . $url);

		$this->config = $this->createMock(IAppConfig::class);
		$this->userRoomService = $this->createMock(UserRoomService::class);

		$this->widget = new RoomWidget($l10n, $urlGenerator, $this->config, $this->userRoomService);
	}

	private function room(int $id, string $name, bool $favorite, int $permission = RoomShare::PERMISSION_ADMIN, bool $running = false, ?int $lastUsed = null): array {
		return [
			'id' => $id,
			'uid' => 'uid-' . $id,
			'name' => $name,
			'permission' => $permission,
			'favorite' => $favorite,
			'lastUsed' => $lastUsed,
			'running' => $running,
		];
	}

	/**
	 * @param list<WidgetItem> $items
	 * @return list<string>
	 */
	private function titles(array $items): array {
		return array_map(static fn (WidgetItem $item) => $item->getTitle(), $items);
	}

	public function testShowsFavoritesFirstThenOtherRooms(): void {
		$this->userRoomService->method('findAll')->with('alice')->willReturn([
			$this->room(1, 'Zeta', true, RoomShare::PERMISSION_USER),
			$this->room(2, 'Alpha', false),
			$this->room(3, 'Beta', true, RoomShare::PERMISSION_ADMIN, true),
			$this->room(4, 'Gamma', false, RoomShare::PERMISSION_USER, false, 1765440000),
		]);

		$items = $this->widget->getItemsV2('alice')->getItems();

		$this->assertSame(['Beta', 'Zeta', 'Gamma', 'Alpha', 'See all rooms'], $this->titles($items));
		$this->assertSame('Meeting in progress', $items[0]->getSubtitle());
		$this->assertSame('', $items[1]->getSubtitle());
		$this->assertSame('bbb.join.index?token=uid-3', $items[0]->getLink());
		$this->assertSame('https://nc.example/apps/bbb/img/app-dark.svg', $items[0]->getIconUrl());
	}

	public function testFavoritesHaveStarOverlay(): void {
		$this->userRoomService->method('findAll')->willReturn([
			$this->room(1, 'Alpha', true),
			$this->room(2, 'Beta', false),
		]);

		$overlays = array_map(static fn (WidgetItem $item) => $item->getOverlayIconUrl(), $this->widget->getItemsV2('alice')->getItems());

		$this->assertSame(['https://nc.example/core/img/actions/starred.svg', '', ''], $overlays);
	}

	public function testRecentlyUsedRoomsComeFirst(): void {
		$this->userRoomService->method('findAll')->willReturn([
			$this->room(1, 'Alpha', false),
			$this->room(2, 'Beta', false, RoomShare::PERMISSION_USER, false, 1765353600),
			$this->room(3, 'Gamma', false, RoomShare::PERMISSION_USER, false, 1765440000),
		]);

		$items = $this->widget->getItemsV2('alice')->getItems();

		$this->assertSame(['Gamma', 'Beta', 'Alpha', 'See all rooms'], $this->titles($items));
	}

	public function testShortListEndsWithLinkToAllRooms(): void {
		$this->config->method('getValueBool')->with('bbb', 'app.navigation')->willReturn(true);
		$this->userRoomService->method('findAll')->willReturn([
			$this->room(1, 'Alpha', false),
		]);

		$items = $this->widget->getItemsV2('alice')->getItems();

		$this->assertCount(2, $items);
		$this->assertSame('See all rooms', $items[1]->getTitle());
		$this->assertSame('bbb.page.index', $items[1]->getLink());
		$this->assertSame('https://nc.example/core/img/actions/more.svg', $items[1]->getIconUrl());
	}

	public function testFullListIsLimitedWithoutExtraItem(): void {
		$this->userRoomService->method('findAll')->willReturn([
			$this->room(1, 'Alpha', true),
			$this->room(2, 'Beta', false),
			$this->room(3, 'Gamma', false),
		]);

		$items = $this->widget->getItemsV2('alice', null, 2)->getItems();

		$this->assertSame(['Alpha', 'Beta'], $this->titles($items));
	}

	public function testEmptyMessageWithoutRooms(): void {
		$this->userRoomService->method('findAll')->willReturn([]);

		$items = $this->widget->getItemsV2('alice');

		$this->assertSame([], $items->getItems());
		$this->assertSame('No rooms', $items->getEmptyContentMessage());
	}

	public function testButtonOpensAppInNavigationMode(): void {
		$this->config->method('getValueBool')->with('bbb', 'app.navigation')->willReturn(true);

		$buttons = $this->widget->getWidgetButtons('alice');

		$this->assertCount(1, $buttons);
		$this->assertSame(WidgetButton::TYPE_MORE, $buttons[0]->getType());
		$this->assertSame('See all rooms', $buttons[0]->getText());
		$this->assertSame('bbb.page.index', $buttons[0]->getLink());
		$this->assertSame('bbb.page.index', $this->widget->getUrl());
	}

	public function testButtonOpensPersonalSettingsInSettingsMode(): void {
		$this->config->method('getValueBool')->with('bbb', 'app.navigation')->willReturn(false);

		$buttons = $this->widget->getWidgetButtons('alice');

		$this->assertSame('settings.PersonalSettings.index?section=bbb', $buttons[0]->getLink());
	}

	public function testWidgetMetadata(): void {
		$this->assertSame('bbb-rooms', $this->widget->getId());
		$this->assertSame('BigBlueButton Rooms', $this->widget->getTitle());
		$this->assertFalse($this->widget->getWidgetOptions()->withRoundItemIcons());
	}
}
