<?php

declare(strict_types=1);

namespace OCA\BigBlueButton\Tests\Settings;

use OCA\BigBlueButton\Settings\Admin;
use OCA\BigBlueButton\Settings\Section;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminTest extends TestCase {
	private IAppConfig&MockObject $config;
	private Admin $admin;

	public function setUp(): void {
		parent::setUp();

		$this->config = $this->createMock(IAppConfig::class);
		$this->admin = new Admin($this->config);
	}

	public function testFormIsInBigBlueButtonSection(): void {
		$section = new Section($this->createMock(IL10N::class), $this->createMock(IURLGenerator::class));

		$this->assertSame($section->getID(), $this->admin->getSection());
	}

	public function testFormRendersAdminTemplate(): void {
		$this->config->method('getValueString')->willReturnMap([
			['bbb', 'api.url', '', false, 'https://bbb.example/'],
			['bbb', 'api.secret', '', false, 'secret'],
			['bbb', 'app.shortener', '', false, ''],
		]);
		$this->config->method('getValueBool')->willReturn(false);

		$response = $this->admin->getForm();

		$this->assertInstanceOf(TemplateResponse::class, $response);
		$this->assertSame('admin', $response->getTemplateName());
		$this->assertSame('https://bbb.example/', $response->getParams()['api.url']);
		$this->assertSame('', $response->getParams()['join.theme']);
	}
}
