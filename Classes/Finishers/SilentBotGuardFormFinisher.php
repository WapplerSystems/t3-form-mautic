<?php

declare(strict_types=1);

namespace WapplerSystems\FormMautic\Finishers;

use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Form\Domain\Finishers\AbstractFinisher;
use WapplerSystems\FormMautic\BotDetection\LegacyUserAgentDetector;

/**
 * Flags bot submissions without telling the bot.
 *
 * Place it before the Mautic finishers. When the request carries a forged legacy
 * user agent (see LegacyUserAgentDetector), it marks the submission as suspicious;
 * MauticDoubleOptIn and MauticSignIn then skip their work, so no DOI email reaches
 * the address the bot entered. All later finishers (redirect, confirmation) still
 * run, the bot gets the normal thank-you response and has no reason to adapt.
 *
 * Options:
 *   mode: 'silent' (default) suppresses the Mautic finishers, 'log' only records
 *         the match, to review a form's traffic before switching it on.
 *   additionalUserAgentPatterns: reason => PCRE pattern, added to the defaults.
 */
class SilentBotGuardFormFinisher extends AbstractFinisher
{
    public const VARIABLE_SCOPE = 'SilentBotGuard';
    public const VARIABLE_SUSPICIOUS = 'suspicious';

    protected $defaultOptions = [
        'mode' => 'silent',
        'additionalUserAgentPatterns' => [],
    ];

    protected function executeInternal(): ?string
    {
        $request = $this->finisherContext->getRequest();
        $userAgent = $request->getHeaderLine('User-Agent');

        $additionalPatterns = $this->parseOption('additionalUserAgentPatterns');
        $detector = new LegacyUserAgentDetector(is_array($additionalPatterns) ? $additionalPatterns : []);
        $reasons = $detector->detect($userAgent);
        if ($reasons === []) {
            return null;
        }

        $silent = $this->parseOption('mode') !== 'log';
        if ($silent) {
            $this->finisherContext->getFinisherVariableProvider()
                ->addOrUpdate(self::VARIABLE_SCOPE, self::VARIABLE_SUSPICIOUS, true);
        }

        $normalizedParams = $request->getAttribute('normalizedParams');
        $this->logger?->warning('SilentBotGuard: suspicious submission on form "{form}" ({action})', [
            'form' => $this->finisherContext->getFormRuntime()->getFormDefinition()->getIdentifier(),
            'action' => $silent ? 'suppressed' : 'logged only',
            'reasons' => implode(',', $reasons),
            'userAgent' => mb_substr($userAgent, 0, 300),
            'ip' => $normalizedParams instanceof NormalizedParams ? $normalizedParams->getRemoteAddress() : '',
        ]);

        return null;
    }
}
