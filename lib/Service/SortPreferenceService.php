<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Service;

use OCA\BigBlueButton\AppInfo\Application;
use OCP\Config\IUserConfig;

/**
 * Sort column and direction of the room manager, stored as user preferences.
 */
class SortPreferenceService {
	public const KEYS = ['name', 'access', 'maxParticipants', 'record', 'favorite'];
	public const ORDERS = ['asc', 'desc'];

	public const DEFAULT_KEY = 'name';
	public const DEFAULT_ORDER = 'asc';

	private const CONFIG_KEY = 'manager.sort.key';
	private const CONFIG_ORDER = 'manager.sort.order';

	public function __construct(
		private IUserConfig $userConfig,
	) {
	}

	/**
	 * Stored sort of the user, falling back to the default for unknown values.
	 *
	 * @return array{key: string, order: string}
	 */
	public function get(string $userId): array {
		$key = $this->userConfig->getValueString($userId, Application::ID, self::CONFIG_KEY, self::DEFAULT_KEY);
		$order = $this->userConfig->getValueString($userId, Application::ID, self::CONFIG_ORDER, self::DEFAULT_ORDER);

		return [
			'key' => in_array($key, self::KEYS, true) ? $key : self::DEFAULT_KEY,
			'order' => in_array($order, self::ORDERS, true) ? $order : self::DEFAULT_ORDER,
		];
	}

	/**
	 * @throws \InvalidArgumentException if the key or the order is unknown
	 */
	public function set(string $userId, string $key, string $order): void {
		if (!in_array($key, self::KEYS, true) || !in_array($order, self::ORDERS, true)) {
			throw new \InvalidArgumentException('Unknown sort key or order');
		}

		$this->userConfig->setValueString($userId, Application::ID, self::CONFIG_KEY, $key);
		$this->userConfig->setValueString($userId, Application::ID, self::CONFIG_ORDER, $order);
	}
}
