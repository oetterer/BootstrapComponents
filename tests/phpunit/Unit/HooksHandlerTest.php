<?php

namespace MediaWiki\Extension\BootstrapComponents\Tests\Unit;

use MediaWiki\Content\Content;
use MediaWiki\Extension\BootstrapComponents\BootstrapComponentsService;
use MediaWiki\Extension\BootstrapComponents\ComponentLibrary;
use MediaWiki\Extension\BootstrapComponents\HooksHandler;
use MediaWiki\Extension\BootstrapComponents\NestingController;
use MediaWiki\Extension\BootstrapComponents\Tests\Fixtures\TestConfig;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use PHPUnit\Framework\TestCase;
use Skin;

/**
 * @covers  \MediaWiki\Extension\BootstrapComponents\HooksHandler
 *
 * @ingroup Test
 *
 * @group   extension-bootstrap-components
 * @group   mediawiki-databaseless
 *
 * @license GNU GPL v3+
 *
 * @since   5.2
 * @author  Tobias Oetterer
 */
class HooksHandlerTest extends TestCase {


	/**
	 * @throws \ConfigException
	 */
	public function testOnScribuntoExternalLibraries() {
		$libraries = [];
		$this->assertTrue(
			HooksHandler::onScribuntoExternalLibraries( '', $libraries )
		);
		$this->assertEquals(
			[],
			$libraries
		);
		$this->assertTrue(
			HooksHandler::onScribuntoExternalLibraries( 'lua', $libraries )
		);
		$this->assertArrayHasKey(
			'mw.bootstrap',
			$libraries
		);
		$this->assertEquals(
			'MediaWiki\\Extension\\BootstrapComponents\\LuaLibrary',
			$libraries['mw.bootstrap']
		);
	}

	public function testOnGalleryGetModes()	{
		$modes = [];
		$hooksHandler = new HooksHandler(
			$this->createMock( BootstrapComponentsService::class ),
			$this->createMock( ComponentLibrary::class ),
			$this->createMock( NestingController::class ),
		);
		$this->assertTrue(
        	$hooksHandler->onGalleryGetModes( $modes )
		);
		$this->assertTrue( isset( $modes['carousel'] ) );
		$this->assertEquals( 'MediaWiki\\Extension\\BootstrapComponents\\CarouselGallery', $modes['carousel'] );
	}

	public function testOnParserAfterParseAddsOnlyTheStylesFix() {
		$parserOutput = new ParserOutput();
		$parser = $this->createMock( Parser::class );
		$parser->method( 'getOutput' )->willReturn( $parserOutput );
		$text = '';

		$this->newHooksHandler()->onParserAfterParse( $parser, $text, null );

		$this->assertContains( 'ext.bootstrapComponents.bootstrap.fix', $parserOutput->getModuleStyles() );
		$this->assertNotContains( 'ext.bootstrap.styles', $parserOutput->getModuleStyles() );
		$this->assertNotContains( 'ext.bootstrap.scripts', $parserOutput->getModuleStyles() );
		$this->assertNotContains( 'ext.bootstrap.styles', $parserOutput->getModules() );
		$this->assertNotContains( 'ext.bootstrap.scripts', $parserOutput->getModules() );
	}

	public function testOnContentAlterParserOutputAddsTheStylesFixToWikitext() {
		$parserOutput = new ParserOutput();

		$this->newHooksHandler()->onContentAlterParserOutput(
			$this->contentWithModel( CONTENT_MODEL_WIKITEXT ), $this->createStub( Title::class ), $parserOutput
		);

		$this->assertContains( 'ext.bootstrapComponents.bootstrap.fix', $parserOutput->getModuleStyles() );
	}

	public function testOnContentAlterParserOutputIgnoresOtherContentModels() {
		$parserOutput = new ParserOutput();

		$this->newHooksHandler()->onContentAlterParserOutput(
			$this->contentWithModel( CONTENT_MODEL_CSS ), $this->createStub( Title::class ), $parserOutput
		);

		$this->assertSame( [], $parserOutput->getModuleStyles() );
	}

	public function testOnGetDoubleUnderscoreIDsRegistersNoImageModal() {
		$ids = [ 'notoc' ];

		$this->newHooksHandler()->onGetDoubleUnderscoreIDs( $ids );

		$this->assertSame( [ 'notoc', 'BSC_NO_IMAGE_MODAL' ], $ids );
	}

	private function contentWithModel( string $model ): Content {
		$content = $this->createStub( Content::class );
		$content->method( 'getModel' )->willReturn( $model );
		return $content;
	}

	public function testOnParserAfterParseAddsStylesOnlyModuleToTheStylesQueue() {
		$parserOutput = $this->parserOutputWithComponentModules( [ 'ext.bootstrapComponents.button.fix' ] );

		$this->assertContains( 'ext.bootstrapComponents.button.fix', $parserOutput->getModuleStyles() );
		$this->assertSame( [], $parserOutput->getModules() );
	}

	public function testOnParserAfterParseAddsModuleWithScriptsToTheGeneralQueue() {
		$parserOutput = $this->parserOutputWithComponentModules( [ 'ext.bootstrapComponents.modal.fix' ] );

		$this->assertSame( [ 'ext.bootstrapComponents.modal.fix' ], $parserOutput->getModules() );
		$this->assertNotContains( 'ext.bootstrapComponents.modal.fix', $parserOutput->getModuleStyles() );
	}

	/**
	 * @param string[] $moduleNames
	 */
	private function parserOutputWithComponentModules( array $moduleNames ): ParserOutput {
		$bootstrapComponentsService = new BootstrapComponentsService( new TestConfig() );
		$bootstrapComponentsService->registerComponentAsActive( 'modal' );

		$componentLibrary = $this->createStub( ComponentLibrary::class );
		$componentLibrary->method( 'isRegistered' )->willReturn( true );
		$componentLibrary->method( 'getModulesFor' )->willReturn( $moduleNames );

		$parserOutput = new ParserOutput();
		$parser = $this->createStub( Parser::class );
		$parser->method( 'getOutput' )->willReturn( $parserOutput );
		$text = '';

		$hooksHandler = new HooksHandler(
			$bootstrapComponentsService,
			$componentLibrary,
			$this->createStub( NestingController::class ),
		);
		$hooksHandler->onParserAfterParse( $parser, $text, null );

		return $parserOutput;
	}

	public function testOnBeforePageDisplayLoadsExtensionBootstrapOnNonProviderContentPage() {
		$out = $this->createMock( OutputPage::class );
		$out->method( 'getModuleStyles' )->willReturn( [ 'ext.bootstrapComponents.bootstrap.fix' ] );
		$out->expects( $this->once() )->method( 'addJsConfigVars' )
			->with( 'wgBootstrapComponentsBootstrapModules', [ 'scripts' => 'ext.bootstrap.scripts', 'styles' => 'ext.bootstrap.styles' ] );
		$out->expects( $this->once() )->method( 'addModuleStyles' )
			->with( [ 'ext.bootstrap.styles' ] );
		$out->expects( $this->once() )->method( 'addModules' )
			->with( [ 'ext.bootstrap.scripts' ] );

		$this->newHooksHandler()->onBeforePageDisplay( $out, $this->newSkin( 'vector' ) );
	}

	public function testOnBeforePageDisplaySkipsExtensionBootstrapOnSkinThatShipsItsOwn() {
		$out = $this->createMock( OutputPage::class );
		$out->method( 'getModuleStyles' )->willReturn( [ 'ext.bootstrapComponents.bootstrap.fix' ] );
		$out->expects( $this->once() )->method( 'addJsConfigVars' )
			->with( 'wgBootstrapComponentsBootstrapModules', [ 'scripts' => 'skins.medik.js', 'styles' => null ] );
		$out->expects( $this->never() )->method( 'addModuleStyles' );
		$out->expects( $this->never() )->method( 'addModules' );

		$this->newHooksHandler()->onBeforePageDisplay( $out, $this->newSkin( 'medik' ) );
	}

	public function testOnBeforePageDisplaySkipsOnlyTheStylesheetOnChameleon() {
		$out = $this->createMock( OutputPage::class );
		$out->method( 'getModuleStyles' )->willReturn( [ 'ext.bootstrapComponents.bootstrap.fix' ] );
		$out->expects( $this->once() )->method( 'addJsConfigVars' )
			->with( 'wgBootstrapComponentsBootstrapModules', [ 'scripts' => 'ext.bootstrap.scripts', 'styles' => null ] );
		$out->expects( $this->never() )->method( 'addModuleStyles' );
		$out->expects( $this->once() )->method( 'addModules' )
			->with( [ 'ext.bootstrap.scripts' ] );

		$this->newHooksHandler()->onBeforePageDisplay( $out, $this->newSkin( 'chameleon' ) );
	}

	public function testOnBeforePageDisplayOnlySetsTheConfigVariableWhenNoContentWasParsed() {
		$out = $this->createMock( OutputPage::class );
		$out->method( 'getModuleStyles' )->willReturn( [] );
		$out->expects( $this->once() )->method( 'addJsConfigVars' )
			->with( 'wgBootstrapComponentsBootstrapModules', [ 'scripts' => 'ext.bootstrap.scripts', 'styles' => 'ext.bootstrap.styles' ] );
		$out->expects( $this->never() )->method( 'addModules' );
		$out->expects( $this->never() )->method( 'addModuleStyles' );

		$this->newHooksHandler()->onBeforePageDisplay( $out, $this->newSkin( 'vector' ) );
	}

	private function newHooksHandler(): HooksHandler {
		return new HooksHandler(
			new BootstrapComponentsService( new TestConfig() ),
			$this->createMock( ComponentLibrary::class ),
			$this->createMock( NestingController::class ),
		);
	}

	private function newSkin( string $skinName ): Skin {
		$skin = $this->createMock( Skin::class );
		$skin->method( 'getSkinName' )->willReturn( $skinName );

		return $skin;
	}
}
