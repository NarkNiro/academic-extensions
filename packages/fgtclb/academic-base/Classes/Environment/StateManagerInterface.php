<?php

declare(strict_types=1);

namespace FGTCLB\AcademicBase\Environment;

use FGTCLB\AcademicBase\Environment\Exception\NoTypo3VersionCompatibleEnvironmentBuilderFound;

/**
 * Describes the mandatory methods of a environment state manager implementation.
 *
 * @internal only to be used within `EXT:academic_*` extensions and not part of public API.
 */
interface StateManagerInterface
{
    /**
     * Create a backup of the current environment and add it on top of the snapshot stack.
     */
    public function backup(): void;

    /**
     * Restore the last environment and remove it from the snapshot stack.
     */
    public function restore(): void;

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
    public function bootstrap(StateBuildContext $stateBuildContext): StateInterface;

    /**
     * Apply provided state to the environment.
     *
     * **Be aware** that this method changes the environment without doing and backup
     * of it nor restores it. See {@see StateManagerInterface::backup()} and method
     * {@see StateManagerInterface::restore()} for snapshot handling.
     */
    public function apply(StateInterface $state): void;
}
