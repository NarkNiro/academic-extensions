<?php

declare(strict_types=1);

namespace FGTCLB\AcademicBase\Core12\Environment;

use FGTCLB\AcademicBase\Environment\StateInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\TypoScriptAspect;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;

/**
 * Provides a single environment snapshot populated by the current environment or used to create a new one.
 * Only for TYPO3 v12.
 *
 * Note that `#[Exclude]` is used intentionally to avoid automatic early compiling into the
 * dependency injection container leading to missing class and other issues for not related
 * TYPO3 version. TYPO3 version aware configuration is handled and re_enabled within the
 * `EXT:academic_base/Configuration/Services.php` file. This class is a DTO and should be
 * excluded always anyway.
 *
 * @internal only to be used within `EXT:academic_*` extensions and not part of public API.
 */
#[Exclude]
final class State implements StateInterface, ExtendedStateInterface
{
    public function __construct(
        private readonly ?ServerRequestInterface $request = null,
        private readonly ?TypoScriptFrontendController $typoScriptFrontendController = null,
        private readonly ?TypoScriptAspect $typoScriptAspect = null,
        private readonly ?PageRenderer $pageRenderer = null,
        private readonly ?BackendUserAuthentication $backendUserAuthentication = null,
        private readonly ?FrontendUserAuthentication $frontendUserAuthentication = null,
    ) {}

    public function request(): ?ServerRequestInterface
    {
        return $this->request;
    }

    public function typoScriptFrontendController(): ?TypoScriptFrontendController
    {
        return $this->typoScriptFrontendController;
    }

    public function typoScriptAspect(): ?TypoScriptAspect
    {
        return $this->typoScriptAspect;
    }

    public function pageRenderer(): ?PageRenderer
    {
        return $this->pageRenderer;
    }

    public function backendUserAuthentication(): ?BackendUserAuthentication
    {
        return $this->backendUserAuthentication;
    }

    public function frontendUserAuthentication(): ?FrontendUserAuthentication
    {
        return $this->frontendUserAuthentication;
    }

    public function withRequest(?ServerRequestInterface $request = null): self
    {
        return new self(
            request: $request,
            typoScriptFrontendController: $this->typoScriptFrontendController,
            typoScriptAspect: $this->typoScriptAspect,
            pageRenderer: $this->pageRenderer,
            backendUserAuthentication: $this->backendUserAuthentication(),
            frontendUserAuthentication: $this->frontendUserAuthentication(),
        );
    }

    public function withTypoScriptFrontendController(?TypoScriptFrontendController $typoScriptFrontendController = null): self
    {
        return new self(
            request: $this->request,
            typoScriptFrontendController: $typoScriptFrontendController,
            typoScriptAspect: $this->typoScriptAspect,
            pageRenderer: $this->pageRenderer,
            backendUserAuthentication: $this->backendUserAuthentication,
            frontendUserAuthentication: $this->frontendUserAuthentication,
        );
    }

    public function withTypoScriptAspect(?TypoScriptAspect $typoScriptAspect = null): self
    {
        return new self(
            request: $this->request,
            typoScriptFrontendController: $this->typoScriptFrontendController,
            typoScriptAspect: $typoScriptAspect,
            pageRenderer: $this->pageRenderer,
            backendUserAuthentication: $this->backendUserAuthentication,
            frontendUserAuthentication: $this->frontendUserAuthentication,
        );
    }

    public function withPageRenderer(?PageRenderer $pageRenderer = null): self
    {
        return new self(
            request: $this->request,
            typoScriptFrontendController: $this->typoScriptFrontendController,
            typoScriptAspect: $this->typoScriptAspect,
            pageRenderer: $pageRenderer,
            backendUserAuthentication: $this->backendUserAuthentication,
            frontendUserAuthentication: $this->frontendUserAuthentication,
        );
    }

    public function withBackendUserAuthentication(?BackendUserAuthentication $backendUserAuthentication = null): self
    {
        return new self(
            request: $this->request,
            typoScriptFrontendController: $this->typoScriptFrontendController,
            typoScriptAspect: $this->typoScriptAspect,
            pageRenderer: $this->pageRenderer,
            backendUserAuthentication: $backendUserAuthentication,
            frontendUserAuthentication: $this->frontendUserAuthentication,
        );
    }

    public function withFrontendUserAuthentication(?FrontendUserAuthentication $frontendUserAuthentication = null): self
    {
        return new self(
            request: $this->request,
            typoScriptFrontendController: $this->typoScriptFrontendController,
            typoScriptAspect: $this->typoScriptAspect,
            pageRenderer: $this->pageRenderer,
            backendUserAuthentication: $this->backendUserAuthentication,
            frontendUserAuthentication: $frontendUserAuthentication,
        );
    }
}
