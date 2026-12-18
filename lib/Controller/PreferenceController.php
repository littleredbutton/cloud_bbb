<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Arawa
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\BigBlueButton\Controller;

use OCA\BigBlueButton\Service\SortPreferenceService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class PreferenceController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private SortPreferenceService $sortPreference,
		private string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Store the sort column and direction of the room manager.
	 */
	#[NoAdminRequired]
	public function setSort(string $key, string $order): DataResponse {
		try {
			$this->sortPreference->set($this->userId, $key, $order);
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse(['key' => $key, 'order' => $order]);
	}
}
