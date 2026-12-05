<?php

declare(strict_types=1);

namespace WapplerSystems\FormMautic\Finishers;

/**
 * For finishers that must not act on a submission SilentBotGuard has flagged.
 * Requires $this->finisherContext, i.e. use it in an AbstractFinisher subclass.
 */
trait SkipsSuspiciousSubmissionsTrait
{
    protected function isSuspiciousSubmission(): bool
    {
        return $this->finisherContext->getFinisherVariableProvider()->get(
            SilentBotGuardFormFinisher::VARIABLE_SCOPE,
            SilentBotGuardFormFinisher::VARIABLE_SUSPICIOUS,
            false
        ) === true;
    }
}
