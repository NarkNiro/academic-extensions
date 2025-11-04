<?php

declare(strict_types=1);

namespace FGTCLB\AcademicBase\Core12\Environment;

use FGTCLB\AcademicBase\Environment\EnvironmentBuilderFactoryInterface;
use FGTCLB\AcademicBase\Environment\Exception\NoTypo3VersionCompatibleEnvironmentBuilderFound;
use FGTCLB\AcademicBase\Environment\StateBuildContext;
use FGTCLB\AcademicBase\Environment\StateInterface;
use FGTCLB\AcademicBase\Environment\StateManagerInterface;
use FGTCLB\AcademicBase\Environment\StateManagerRootStateInterfaceHelperMethodsTrait;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\TypoScriptAspect;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Default implementation of {@see StateManagerInterface} for  TYPO3 v12.
 *
 * Note that `#[Exclude]` is used intentionally to avoid automatic early compiling into the
 * dependency injection container leading to missing class and other issues for not related
 * TYPO3 version. TYPO3 version aware configuration is handled and re_enabled within the
 * `EXT:academic_base/Configuration/Services.php` file.
 *
 * @internal only to be used within `EXT:academic_*` extensions and not part of public API.
 */
#[Exclude]
final class StateManager implements StateManagerInterface
{
    use StateManagerRootStateInterfaceHelperMethodsTrait;

    /**
     * @var State[]
     */
    private array $stack = [];

    public function __construct(
        private readonly EnvironmentBuilderFactoryInterface $environmentBuilderFactory,
        private readonly Context $context,
    ) {}

    /**
     * Create a backup of the current environment and add it on top of the snapshot stack.
     */
    public function backup(): void
    {
        /** @var TypoScriptAspect|null $typoScriptAspect */
        $typoScriptAspect = $this->context->hasAspect('typoscript') ? $this->context->getAspect('typoscript') : null;
        $state = $this->backupStateInterface(new State());
        /** @var State $state */
        array_push(
            $this->stack,
            $state->withTypoScriptAspect($typoScriptAspect),
        );
    }

    /**
     * Restore the last environment and remove it from the snapshot stack.
     */
    public function restore(): void
    {
        /** @var State $state */
        $state = array_pop($this->stack) ?? new State();
        $this->apply($state);
    }

    /**
     * Create a state for `$pageId` and populate the environment with it,
     * returning the created state elements as {@see StateInterface}.
     *
     * **Be aware** that this method changes the environment without doing and backup
     * of it nor restores it if {@see StateBuildContext::$autoApplyBootstrappedEnvironment}
     * is set to true. For snapshot handling see following methods:
     *
     * - {@see StateManagerInterface::backup()}
     * - {@see StateManagerInterface::restore()}
     *
     * @throws NoTypo3VersionCompatibleEnvironmentBuilderFound
     */
    public function bootstrap(StateBuildContext $stateBuildContext): StateInterface
    {
        $state = $this->environmentBuilderFactory->create($stateBuildContext)->build($stateBuildContext);
        if (!in_array(ExtendedStateInterface::class, class_implements($state), true)) {
            throw new \RuntimeException(
                sprintf(
                    'Class "%s" does not implement extended interface "%s".',
                    $state::class,
                    ExtendedStateInterface::class,
                ),
                1762264455,
            );
        }
        /** @var StateInterface&ExtendedStateInterface $state */
        if ($stateBuildContext->autoApplyBootstrappedEnvironment) {
            $this->apply($state);
        }
        return $state;
    }

    /**
     * Apply provided state to the environment.
     *
     * **Be aware** that this method changes the environment without doing and backup
     * of it nor restores it. See {@see StateManagerInterface::backup()} and method
     * {@see StateManagerInterface::restore()} for snapshot handling.
     */
    public function apply(StateInterface $state): void
    {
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
        if ($state instanceof ExtendedStateInterface) {
            // Handle state for extended interface.
            if ($state->typoScriptAspect() !== null) {
                $this->context->setAspect('typoscript', $state->typoScriptAspect());
            } else {
                $this->context->unsetAspect('typoscript');
            }
        }
    }
}
