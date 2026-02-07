<?php

declare(strict_types=1);

namespace SessionForge\TwoFactor;

use SessionForge\Contracts\TwoFactorProvider;
use SessionForge\Exception\TwoFactorException;
use SessionForge\TwoFactorChallenge;

/**
 * Delegates 2FA code retrieval to a consumer-supplied callable — the escape
 * hatch for human-in-the-loop flows (block on a human, poll an inbox, etc).
 */
final class CallbackProvider implements TwoFactorProvider
{
    private readonly \Closure $callback;

    /**
     * @param callable(TwoFactorChallenge): string $callback
     */
    public function __construct(callable $callback)
    {
        $this->callback = \Closure::fromCallable($callback);
    }

    /**
     * @throws TwoFactorException if the callback throws — passed through as-is,
     *         or wrapped with the original as `previous` for any other throwable.
     */
    public function getCode(TwoFactorChallenge $challenge): string
    {
        try {
            return ($this->callback)($challenge);
        } catch (TwoFactorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new TwoFactorException(
                sprintf('The 2FA callback threw for key "%s".', $challenge->key),
                previous: $e,
            );
        }
    }
}
