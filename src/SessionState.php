<?php

declare(strict_types=1);

namespace SessionForge;

/**
 * The unit of persistence for a `SessionStore`. Immutable — "changes" return
 * a new instance.
 */
final readonly class SessionState
{
    /**
     * @param array<int, array<string, mixed>> $cookies  Serialized cookie jar.
     * @param array<string, mixed>             $metadata Arbitrary consumer data
     *                                                    (tenant id, last-known
     *                                                    URL, tokens, etc.).
     */
    public function __construct(
        public array $cookies,
        public array $metadata = [],
        public ?\DateTimeImmutable $createdAt = null,
        public ?\DateTimeImmutable $lastUsedAt = null,
    ) {
    }

    public function withLastUsedAt(\DateTimeImmutable $t): self
    {
        return new self(
            cookies: $this->cookies,
            metadata: $this->metadata,
            createdAt: $this->createdAt,
            lastUsedAt: $t,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return new self(
            cookies: $this->cookies,
            metadata: $metadata,
            createdAt: $this->createdAt,
            lastUsedAt: $this->lastUsedAt,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'cookies' => $this->cookies,
            'metadata' => $this->metadata,
            'createdAt' => $this->createdAt?->format(\DateTimeInterface::ATOM),
            'lastUsedAt' => $this->lastUsedAt?->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws \TypeError if the "cookies" key is missing or is not an array.
     */
    public static function fromArray(array $data): self
    {
        if (!array_key_exists('cookies', $data) || !is_array($data['cookies'])) {
            throw new \TypeError('SessionState::fromArray(): the "cookies" key must be present and must be an array.');
        }

        /** @var array<int, array<string, mixed>> $cookies */
        $cookies = $data['cookies'];
        /** @var array<string, mixed> $metadata */
        $metadata = $data['metadata'] ?? [];

        return new self(
            cookies: $cookies,
            metadata: $metadata,
            createdAt: isset($data['createdAt']) ? new \DateTimeImmutable((string) $data['createdAt']) : null,
            lastUsedAt: isset($data['lastUsedAt']) ? new \DateTimeImmutable((string) $data['lastUsedAt']) : null,
        );
    }
}
