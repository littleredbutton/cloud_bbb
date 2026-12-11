<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Db;

use OCP\AppFramework\Db\Entity;

/**
 * State of a room for one user.
 *
 * @method string getUserId()
 * @method int getRoomId()
 * @method bool getFavorite()
 * @method int|null getLastUsed()
 * @method void setUserId(string $userId)
 * @method void setRoomId(int $roomId)
 * @method void setFavorite(bool $favorite)
 * @method void setLastUsed(?int $lastUsed)
 */
class UserRoom extends Entity {
	protected $userId;
	protected $roomId;
	protected $favorite = false;
	protected $lastUsed;

	public function __construct() {
		$this->addType('roomId', 'integer');
		$this->addType('favorite', 'boolean');
		$this->addType('lastUsed', 'integer');
	}
}
