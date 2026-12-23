<?php declare(strict_types=1);
/*
 * This file is part of PHPUnit.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace PHPUnit\Runner\Parallel;

use function serialize;
use function sprintf;
use function str_starts_with;
use function strlen;
use function unserialize;
use PHPUnit\Event\EventCollection;

/**
 * A collection of events in the serialized form in which a worker streams it.
 *
 * The events of a unit that waits for its turn in the release sequence are
 * written to a file (see EventSpool). Keeping them in the form in which they
 * arrived means that they are unserialized once, when they are forwarded,
 * instead of being unserialized, serialized, and unserialized again.
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise for PHPUnit
 *
 * @internal This class is not covered by the backward compatibility promise for PHPUnit
 */
final readonly class SerializedEventCollection
{
    private string $serializedEvents;

    public static function fromEvents(EventCollection $events): self
    {
        return new self(serialize($events));
    }

    /**
     * Returns null when the string is not a serialized collection of events.
     *
     * Only the beginning of the string is looked at: whether the events can be
     * unserialized is known once events() is called.
     */
    public static function fromString(string $serializedEvents): ?self
    {
        $prefix = sprintf('O:%d:"%s":', strlen(EventCollection::class), EventCollection::class);

        if (!str_starts_with($serializedEvents, $prefix)) {
            return null;
        }

        return new self($serializedEvents);
    }

    private function __construct(string $serializedEvents)
    {
        $this->serializedEvents = $serializedEvents;
    }

    public function asString(): string
    {
        return $this->serializedEvents;
    }

    /**
     * Returns null when the events cannot be unserialized.
     */
    public function events(): ?EventCollection
    {
        $events = @unserialize($this->serializedEvents);

        if (!$events instanceof EventCollection) {
            return null;
        }

        return $events;
    }
}
