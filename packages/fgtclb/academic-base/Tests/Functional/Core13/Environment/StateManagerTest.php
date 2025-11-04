<?php

declare(strict_types=1);

namespace FGTCLB\AcademicBase\Tests\Functional\Core13\Environment;

use FGTCLB\AcademicBase\Core13\Environment\ExtendedStateInterface;
use FGTCLB\AcademicBase\Core13\Environment\State;
use FGTCLB\AcademicBase\Core13\Environment\StateManager;
use FGTCLB\AcademicBase\Environment\EnvironmentBuilderFactoryInterface;
use FGTCLB\AcademicBase\Environment\EnvironmentBuilderInterface;
use FGTCLB\AcademicBase\Environment\StateInterface;
use FGTCLB\AcademicBase\Tests\Functional\AbstractAcademicBaseTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Aspect\PreviewAspect;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;

final class StateManagerTest extends AbstractAcademicBaseTestCase
{
    protected function tearDown(): void
    {
        unset(
            $GLOBALS['TYPO3_REQUEST'],
            $GLOBALS['TSFE'],
        );
        parent::tearDown();
    }

    #[Group('not-core-12')]
    #[Test]
    public function backupAddsExpectedStateOnInternalStack(): void
    {
        $previewAspectMock = new PreviewAspect();
        $previewAspectSplObjectHash = spl_object_hash($previewAspectMock);
        $context = GeneralUtility::makeInstance(Context::class);
        $context->setAspect('frontend.preview', $previewAspectMock);
        $requestMock = $this->createMock(ServerRequestInterface::class);
        $requestMock->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $typoScriptFrontendControllerMock = $this->createMock(TypoScriptFrontendController::class);
        $GLOBALS['TYPO3_REQUEST'] = $requestMock;
        $GLOBALS['TSFE'] = $typoScriptFrontendControllerMock;
        $environmentBuilderMock = $this->createEnvironmentBuilderMock();
        $environmentBuilderFactoryMock = $this->createEnvironmentBuilderFactoryMock($environmentBuilderMock);
        $stateManager = $this->createStateManager($context, $environmentBuilderFactoryMock);
        $stateManagerReflection = new \ReflectionObject($stateManager);
        $stackPropertyReflection = $stateManagerReflection->getProperty('stack');
        // before
        $this->assertCount(0, $stackPropertyReflection->getValue($stateManager));
        $this->assertIsObject($GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertIsObject($GLOBALS['TSFE'] ?? null);
        $this->assertIsObject($context->getAspect('frontend.preview'));
        $this->assertSame($requestMock, $GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertSame($typoScriptFrontendControllerMock, $GLOBALS['TSFE'] ?? null);
        $this->assertSame($previewAspectSplObjectHash, spl_object_hash($context->getAspect('frontend.preview')));
        // backup 1
        $stateManager->backup();
        // after
        $this->assertCount(1, $stackPropertyReflection->getValue($stateManager));
        $stack = $stackPropertyReflection->getValue($stateManager);
        $this->assertCount(1, $stack);
        $this->assertArrayHasKey(0, $stack);
        $firstState = $stack[0] ?? null;
        $this->assertInstanceOf(StateInterface::class, $firstState);
        $this->assertInstanceOf(ExtendedStateInterface::class, $firstState);
        $this->assertInstanceOf(State::class, $firstState);
        $this->assertIsObject($firstState->request());
        $this->assertIsObject($firstState->typoScriptFrontendController());
        $this->assertIsObject($firstState->previewAspect());
        $this->assertSame($requestMock, $firstState->request());
        $this->assertSame($typoScriptFrontendControllerMock, $firstState->typoScriptFrontendController());
        $this->assertSame($previewAspectSplObjectHash, spl_object_hash($firstState->previewAspect()));
    }

    #[Group('not-core-12')]
    #[Test]
    public function backupAddsExpectedStateAsSecondItemOnInternalStack(): void
    {
        $previewAspectMock = new PreviewAspect();
        $previewAspectSplObjectHash = spl_object_hash($previewAspectMock);
        $context = GeneralUtility::makeInstance(Context::class);
        $requestMock = $this->createMock(ServerRequestInterface::class);
        $requestMock->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $typoScriptFrontendControllerMock = $this->createMock(TypoScriptFrontendController::class);
        $environmentBuilderMock = $this->createEnvironmentBuilderMock();
        $environmentBuilderFactoryMock = $this->createEnvironmentBuilderFactoryMock($environmentBuilderMock);
        $stateManager = $this->createStateManager($context, $environmentBuilderFactoryMock);
        $stateManagerReflection = new \ReflectionObject($stateManager);
        $stackPropertyReflection = $stateManagerReflection->getProperty('stack');
        // before
        $this->assertCount(0, $stackPropertyReflection->getValue($stateManager));
        $this->assertNull($GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertNull($GLOBALS['TSFE'] ?? null);
        $this->assertNotSame($requestMock, $GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertNotSame($typoScriptFrontendControllerMock, $GLOBALS['TSFE'] ?? null);
        $this->assertFalse($context->hasAspect('frontend.preview'));
        // backup 1
        $stateManager->backup();
        // change environment
        $GLOBALS['TYPO3_REQUEST'] = $requestMock;
        $GLOBALS['TSFE'] = $typoScriptFrontendControllerMock;
        $context->setAspect('frontend.preview', $previewAspectMock);
        $this->assertIsObject($GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertIsObject($GLOBALS['TSFE'] ?? null);
        $this->assertIsObject($context->getAspect('frontend.preview'));
        $this->assertSame($requestMock, $GLOBALS['TYPO3_REQUEST'] ?? null);
        $this->assertSame($typoScriptFrontendControllerMock, $GLOBALS['TSFE'] ?? null);
        $this->assertTrue($context->hasAspect('frontend.preview'));
        $this->assertSame($previewAspectSplObjectHash, spl_object_hash($context->getAspect('frontend.preview')));
        // backup 2
        $stateManager->backup();
        // after
        $this->assertCount(2, $stackPropertyReflection->getValue($stateManager));
        $stack = $stackPropertyReflection->getValue($stateManager);
        $this->assertCount(2, $stack);
        $this->assertArrayHasKey(0, $stack);
        $this->assertArrayHasKey(1, $stack);
        $firstState = $stack[0] ?? null;
        $this->assertInstanceOf(StateInterface::class, $firstState);
        $this->assertInstanceOf(ExtendedStateInterface::class, $firstState);
        $this->assertInstanceOf(State::class, $firstState);
        $this->assertNull($firstState->request());
        $this->assertNull($firstState->typoScriptFrontendController());
        $this->assertNull($firstState->previewAspect());
        $secondState = $stack[1] ?? null;
        $this->assertInstanceOf(StateInterface::class, $secondState);
        $this->assertInstanceOf(ExtendedStateInterface::class, $secondState);
        $this->assertInstanceOf(State::class, $secondState);
        $this->assertIsObject($secondState->request());
        $this->assertIsObject($secondState->typoScriptFrontendController());
        $this->assertIsObject($secondState->previewAspect());
        $this->assertSame($requestMock, $secondState->request());
        $this->assertSame($typoScriptFrontendControllerMock, $secondState->typoScriptFrontendController());
        $this->assertSame($previewAspectSplObjectHash, spl_object_hash($secondState->previewAspect()));
    }

    public function createEnvironmentBuilderFactoryMock(
        EnvironmentBuilderInterface $frontendEnvironmentBuilder,
    ): MockObject&EnvironmentBuilderFactoryInterface {
        $environmentBuilderFactoryMock = $this->createMock(EnvironmentBuilderFactoryInterface::class);
        $environmentBuilderFactoryMock
            ->method('create')
            ->willReturnCallback(function (ApplicationType $applicationType) use ($frontendEnvironmentBuilder) {
                if ($applicationType === ApplicationType::BACKEND) {
                    throw new \RuntimeException(
                        'Only frontend applicationType implemented for mocked environmentFactoryMock',
                        1762302530,
                    );
                }
                return $frontendEnvironmentBuilder;
            });
        return $environmentBuilderFactoryMock;
    }

    public function createEnvironmentBuilderMock(): MockObject&EnvironmentBuilderInterface
    {
        return $this->createMock(EnvironmentBuilderInterface::class);
    }

    public function createStateManager(
        ?Context $context = null,
        ?EnvironmentBuilderFactoryInterface $environmentBuilderFactory = null,
    ): StateManager {
        $context ??= $this->get(Context::class);
        $environmentBuilderFactory ??= $this->get(EnvironmentBuilderFactoryInterface::class);
        return new StateManager(
            environmentBuilderFactory: $environmentBuilderFactory,
            context: $context,
        );
    }
}
