<?php

namespace Lexik\Bundle\JWTAuthenticationBundle\Signature;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;

/**
 * Object representation of a JSON Web Signature loaded from an
 * existing JSON Web Token.
 *
 * @author Robin Chalas <robin.chalas@gmail.com>
 */
final class LoadedJWS
{
    public const VERIFIED = 'verified';
    public const EXPIRED = 'expired';
    public const INVALID = 'invalid';

    private array $header;
    private array $payload;
    private ?string $state = null;
    private int $clockSkew;
    private bool $shouldCheckExpiration;
    private ?ClockInterface $clock;

    public function __construct(array $payload, bool $isVerified, bool $shouldCheckExpiration = true, array $header = [], int $clockSkew = 0, ?ClockInterface $clock = null)
    {
        $this->clock = $clock;
        $this->payload = $payload;
        $this->header = $header;
        $this->shouldCheckExpiration = $shouldCheckExpiration;
        $this->clockSkew = $clockSkew;

        if (true === $isVerified) {
            $this->state = self::VERIFIED;
        }

        $this->checkIssuedAt();
        $this->checkExpiration();
    }

    public function getHeader(): array
    {
        return $this->header;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function isVerified(): bool
    {
        return self::VERIFIED === $this->state;
    }

    public function isExpired(): bool
    {
        $this->checkExpiration();

        return self::EXPIRED === $this->state;
    }

    public function isInvalid(): bool
    {
        return self::INVALID === $this->state;
    }

    private function checkExpiration(): void
    {
        if (!$this->shouldCheckExpiration) {
            return;
        }

        if (!isset($this->payload['exp']) || !is_numeric($this->payload['exp'])) {
            $this->state = self::INVALID;

            return;
        }

        $now = ($this->clock ?? Clock::get())->now()->getTimestamp();
        if ($this->clockSkew <= $now - $this->payload['exp']) {
            $this->state = self::EXPIRED;
        }
    }

    /**
     * Ensures that the iat claim is not in the future.
     */
    private function checkIssuedAt(): void
    {
        $now = ($this->clock ?? Clock::get())->now()->getTimestamp();
        if (isset($this->payload['iat']) && (int) $this->payload['iat'] - $this->clockSkew > $now) {
            $this->state = self::INVALID;
        }
    }
}
