<?php

namespace MediaWiki\Extension\BootstrapComponents\Tests\Unit;

use MediaWiki\Content\WikitextContent;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use PHPUnit\Framework\TestCase;

/**
 * Renders pages with Parsoid through the wiki's own content renderer, so the extension's hooks run as
 * they do for a page view.
 *
 * @covers  \MediaWiki\Extension\BootstrapComponents\HooksHandler
 * @covers  \MediaWiki\Extension\BootstrapComponents\ApplicationFactory
 *
 * @group   extension-bootstrap-components
 */
class ParsoidPageRenderingTest extends TestCase {

	public function testPageLoadsTheBootstrapStylesFix() {
		$this->assertContains(
			'ext.bootstrapComponents.bootstrap.fix',
			$this->render( 'Text' )->getModuleStyles()
		);
	}

	public function testParserFunctionComponentLoadsItsModule() {
		$this->assertContains(
			'ext.bootstrapComponents.tooltip.fix',
			$this->render( '{{#bootstrap_tooltip: Word|text=Tip}}' )->getModules()
		);
	}

	public function testComponentErrorPutsThePageInTheErrorTrackingCategory() {
		$this->assertContains(
			'Pages_with_bootstrap_component_errors',
			$this->render( '{{#bootstrap_button:}}' )->getCategoryNames()
		);
	}

	public function testComponentErrorOnALegacyPageAfterAParsoidPageIsInTheErrorTrackingCategory() {
		$this->render( '{{#bootstrap_button:}}' );

		$this->assertContains(
			'Pages_with_bootstrap_component_errors',
			$this->renderWithNewLegacyParser( '{{#bootstrap_badge:}}' )->getCategoryNames()
		);
	}

	public function testNoImageModalSwitchIsNotShownOnThePage() {
		$this->assertStringNotContainsString(
			'NOIMAGEMODAL',
			$this->render( "__NOIMAGEMODAL__\nText" )->getContentHolderText()
		);
	}

	private function render( string $wikitext ): ParserOutput {
		$parserOptions = ParserOptions::newFromAnon();
		$parserOptions->setUseParsoid();

		return MediaWikiServices::getInstance()->getContentRenderer()->getParserOutput(
			new WikitextContent( $wikitext ),
			$this->title(),
			null,
			$parserOptions
		);
	}

	private function renderWithNewLegacyParser( string $wikitext ): ParserOutput {
		return MediaWikiServices::getInstance()->getParserFactory()->create()->parse(
			$wikitext,
			$this->title(),
			ParserOptions::newFromAnon()
		);
	}

	private function title(): Title {
		return Title::makeTitle( NS_MAIN, 'ParsoidPageRenderingTest' );
	}

}
