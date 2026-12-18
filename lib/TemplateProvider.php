<?php

namespace OCA\BigBlueButton;

use OCA\BigBlueButton\Service\SortPreferenceService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IUserSession;
use OCP\Util;

class TemplateProvider {

	public function __construct(
		private IAppConfig $config,
		private IL10N $l,
		private IInitialState $initialState,
		private IUserSession $userSession,
		private SortPreferenceService $sortPreference,
	) {
	}

	/**
	 * Full page room manager, used as app navigation entry.
	 */
	public function getManager(): TemplateResponse {
		$this->provideManagerState();
		Util::addScript('bbb', 'bbb-main');

		return new TemplateResponse('bbb', 'manager');
	}

	/**
	 * Room manager embedded in the personal settings.
	 */
	public function getPersonalSettings(): TemplateResponse {
		$this->provideManagerState();
		Util::addScript('bbb', 'bbb-personal');

		return new TemplateResponse('bbb', 'settings-personal', [], TemplateResponse::RENDER_AS_BLANK);
	}

	private function provideManagerState(): void {
		$warning = '';

		if (empty($this->config->getValueString('bbb', 'api.url')) || empty($this->config->getValueString('bbb', 'api.secret'))) {
			$warning = $this->l->t('API URL or secret not configured. Please contact your administrator.');
		}

		$this->initialState->provideInitialState('warning', $warning);
		$this->initialState->provideInitialState('shortener', $this->config->getValueString('bbb', 'app.shortener', ''));

		$userId = $this->userSession->getUser()?->getUID();
		$this->initialState->provideInitialState('sort', $userId === null
			? ['key' => SortPreferenceService::DEFAULT_KEY, 'order' => SortPreferenceService::DEFAULT_ORDER]
			: $this->sortPreference->get($userId));
	}
}
