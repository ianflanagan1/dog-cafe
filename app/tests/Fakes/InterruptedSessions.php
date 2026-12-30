<?php

declare(strict_types=1);

namespace Tests\Fakes;

use Closure;
use IanFlanagan\PhpClock\Instant;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\Sessions;
use Override;

/**
 * Sessions where another request can act after one has read its session and before it saves it.
 */
final class InterruptedSessions implements Sessions
{
    /** @var ?string What the interruption gave. Null until there has been one */
    public private(set) ?string $interruptionGave = null;

    /** @var ?Closure(): ?string */
    private ?Closure $interruption = null;

    public function __construct(private readonly Sessions $sessions)
    {
    }

    /**
     * @param Closure(): ?string $interruption
     */
    public function beforeTheNextSave(Closure $interruption): void
    {
        $this->interruption = $interruption;
    }

    #[Override]
    public function find(SentSessionId $id, Instant $now): ?Session
    {
        return $this->sessions->find($id, $now);
    }

    #[Override]
    public function save(Session $session, Instant $now): Success|Failure
    {
        $interruption = $this->interruption;
        $this->interruption = null;

        if ($interruption instanceof Closure) {
            $this->interruptionGave = $interruption();
        }

        return $this->sessions->save($session, $now);
    }

    #[Override]
    public function delete(SentSessionId $id): bool
    {
        return $this->sessions->delete($id);
    }
}
