<?php

namespace OCA\BigBlueButton\Tests;

use OCA\BigBlueButton\Service\SortPreferenceService;
use OCA\BigBlueButton\TemplateProvider;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TemplateProviderTest extends TestCase {
	private IAppConfig&MockObject $config;
	private IInitialState&MockObject $initialState;
	private IUserSession&MockObject $userSession;
	private SortPreferenceService&MockObject $sortPreference;
	private TemplateProvider $templateProvider;

	public function setUp(): void {
		parent::setUp();

		$this->config = $this->createMock(IAppConfig::class);
		$this->initialState = $this->createMock(IInitialState::class);

		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnArgument(0);

		$this->userSession = $this->createMock(IUserSession::class);
		$this->sortPreference = $this->createMock(SortPreferenceService::class);

		$this->templateProvider = new TemplateProvider($this->config, $l, $this->initialState, $this->userSession, $this->sortPreference);
	}

	private function mockConfig(string $url, string $secret, string $shortener): void {
		$this->config->method('getValueString')->willReturnMap([
			['bbb', 'api.url', '', false, $url],
			['bbb', 'api.secret', '', false, $secret],
			['bbb', 'app.shortener', '', false, $shortener],
		]);
	}

	public function testManagerIsAFullPage(): void {
		$this->mockConfig('https://bbb.example/', 'secret', 'https://short.example/{token}');
		$state = [];
		$this->initialState->method('provideInitialState')
			->willReturnCallback(function (string $key, mixed $value) use (&$state) {
				$state[$key] = $value;
			});

		$response = $this->templateProvider->getManager();

		$this->assertInstanceOf(TemplateResponse::class, $response);
		$this->assertEquals('manager', $response->getTemplateName());
		$this->assertEquals(TemplateResponse::RENDER_AS_USER, $response->getRenderAs());
		$this->assertEquals([
			'warning' => '',
			'shortener' => 'https://short.example/{token}',
			'sort' => ['key' => 'name', 'order' => 'asc'],
		], $state);
	}

	public function testPersonalSettingsAreRenderedBlank(): void {
		$this->mockConfig('https://bbb.example/', 'secret', '');
		$this->initialState->expects($this->exactly(3))->method('provideInitialState');

		$response = $this->templateProvider->getPersonalSettings();

		$this->assertEquals('settings-personal', $response->getTemplateName());
		$this->assertEquals(TemplateResponse::RENDER_AS_BLANK, $response->getRenderAs());
	}

	public function testWarningIfApiIsNotConfigured(): void {
		$this->mockConfig('', '', '');
		$state = [];
		$this->initialState->method('provideInitialState')
			->willReturnCallback(function (string $key, mixed $value) use (&$state) {
				$state[$key] = $value;
			});

		$this->templateProvider->getManager();

		$this->assertEquals('API URL or secret not configured. Please contact your administrator.', $state['warning']);
	}

	public function testSortPreferenceOfUser(): void {
		$this->mockConfig('https://bbb.example/', 'secret', '');
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$this->userSession->method('getUser')->willReturn($user);
		$this->sortPreference->method('get')->with('alice')->willReturn(['key' => 'favorite', 'order' => 'desc']);
		$state = [];
		$this->initialState->method('provideInitialState')
			->willReturnCallback(function (string $key, mixed $value) use (&$state) {
				$state[$key] = $value;
			});

		$this->templateProvider->getManager();

		$this->assertEquals(['key' => 'favorite', 'order' => 'desc'], $state['sort']);
	}
}
