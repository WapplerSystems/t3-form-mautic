<?php

declare(strict_types=1);

namespace WapplerSystems\FormMautic\BotDetection;

/**
 * Recognises user agents of browsers that have been extinct for a decade or more.
 *
 * Sign-up bots often rotate through an old UA list (MSIE 6–8 with AOL builds,
 * BonEcho, Camino, Arora …) while actually running a current headless browser:
 * they speak HTTP/2 and execute fetch(), which none of these browsers could. A
 * real visitor with such a browser could not even render the site's JavaScript,
 * so a match is a reliable sign of a forged user agent.
 *
 * Deliberately conservative: current browsers (Chrome/Firefox ≥ 50, Safari ≥ 10,
 * Edge, IE 11) never match.
 */
final class LegacyUserAgentDetector
{
    /**
     * @var array<string, string> reason => PCRE pattern (case-insensitive)
     */
    public const DEFAULT_PATTERNS = [
        'msie' => '/\bMSIE [1-9]\d?\./',                 // IE ≤ 10 (IE 11 has no "MSIE")
        'aol' => '/\bAOL ?\d|AOLBuild/',
        'legacyShell' => '/\b(?:Avant Browser|Acoo Browser|Maxthon\/[1-2]\.|MyIE2|Crazy Browser)\b/',
        'legacyGecko' => '/\b(?:BonEcho|Camino|Arora|Minefield|GranParadiso|Shiretoko|Iceweasel|Flock|K-Meleon|Netscape\d?|Navigator|SeaMonkey\/1\.)\//',
        'oldFirefox' => '/\bFirefox\/(?:[1-9]|[1-4]\d)\./',  // Firefox < 50 (2016)
        'oldChrome' => '/\bChrome\/(?:[1-9]|[1-4]\d)\./',    // Chrome < 50 (2016)
        'oldSafari' => '/\bVersion\/[1-9]\.[\d.]* (?:Mobile\/\S+ )?Safari\//', // Safari < 10
        'presto' => '/^Opera\/\d|\bPresto\//',
        'oldGeckoRv' => '/\brv:1\.\d/',                        // Gecko 1.x (Firefox ≤ 3.6)
        'ancientOs' => '/\b(?:Windows (?:95|98|ME|CE)|Win(?:95|98|9x)|PPC Mac OS X|Mac_PowerPC|AmigaOS|Syllable|Inferno|BeOS|OS\/2)\b/',
        'oldWebKit' => '/\bAppleWebKit\/(?:[1-4]\d\d|5[0-2]\d)\b/', // WebKit < 530 (Safari ≤ 3, 2008)
        'oldGeckoBuild' => '/\bGecko\/(?:19|200\d)\d{4}\b/',          // Gecko build dated before 2010
        'oldMozillaToken' => '/^Mozilla\/[1-4]\./',                    // every current browser sends Mozilla/5.0
        'quotedUserAgent' => '/^["\']/',                               // a literal quote: broken bot config
    ];

    /**
     * @param array<string, string> $additionalPatterns reason => PCRE pattern
     */
    public function __construct(private readonly array $additionalPatterns = []) {}

    /**
     * @return list<string> the matched reasons, empty when the UA looks current
     */
    public function detect(string $userAgent): array
    {
        $userAgent = trim($userAgent);
        if ($userAgent === '') {
            return ['emptyUserAgent'];
        }
        $reasons = [];
        foreach ([...self::DEFAULT_PATTERNS, ...$this->additionalPatterns] as $reason => $pattern) {
            if (@preg_match($pattern, $userAgent) === 1) {
                $reasons[] = (string)$reason;
            }
        }
        return $reasons;
    }
}
