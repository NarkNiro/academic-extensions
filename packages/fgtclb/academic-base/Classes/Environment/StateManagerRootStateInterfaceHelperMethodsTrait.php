<?php

declare(strict_types=1);

namespace FGTCLB\AcademicBase\Environment;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;

/**
 * This trait provides internal methods for {@see StateInterface} provided getter methods to use them
 * in {@see StateManagerInterface} implementation for the base interface and reduce code duplication.
 *
 * @internal only to be used within `EXT:academic_*` extensions and not part of public API.
 */
trait StateManagerRootStateInterfaceHelperMethodsTrait
{
    final protected function applyStateInterface(StateInterface $state): void
    {
        if (!$this instanceof StateManagerInterface) {
            throw new \RuntimeException(
                sprintf(
                    'Trait "%s" must be only used on classes implementing "%s", provided "%s" does not.',
                    StateManagerRootStateInterfaceHelperMethodsTrait::class,
                    StateInterface::class,
                    static::class,
                ),
                1762340764,
            );
        }
        if ($state->request() !== null) {
            $GLOBALS['TYPO3_REQUEST'] = $state->request();
        } else {
            unset($GLOBALS['TYPO3_REQUEST']);
        }
        if ($state->typoScriptFrontendController() !== null) {
            $GLOBALS['TSFE'] = $state->typoScriptFrontendController();
        } else {
            unset($GLOBALS['TSFE']);
        }
        // Restore safed PageRender or clean it up at least.
        $instances = GeneralUtility::getSingletonInstances();
        unset($instances[PageRenderer::class]);
        GeneralUtility::resetSingletonInstances($instances);
        if ($state->pageRenderer() !== null) {
            GeneralUtility::setSingletonInstance(PageRenderer::class, $state->pageRenderer());
        }
    }

    final protected function backupStateInterface(StateInterface $state): StateInterface
    {
        /** @var ServerRequestInterface|null $request */
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        /** @var TypoScriptFrontendController|null $typoScriptFrontendController */
        $typoScriptFrontendController = $GLOBALS['TSFE'] ?? null;
        $applicationType = $request !== null && $request->getAttribute('applicationType') ?: null;
        $pageRenderer = $request !== null && $applicationType !== null ? GeneralUtility::makeInstance(PageRenderer::class) : null;
        return $state
            ->withRequest($request)
            ->withTypoScriptFrontendController($typoScriptFrontendController)
            ->withPageRenderer($pageRenderer);
    }
}
