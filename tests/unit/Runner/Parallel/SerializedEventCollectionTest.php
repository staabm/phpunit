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
use function substr;
use PHPUnit\Event\EventCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(SerializedEventCollection::class)]
#[Small]
final class SerializedEventCollectionTest extends TestCase
{
    public function testCanBeCreatedFromEventsAndFromTheirSerializedForm(): void
    {
        $events     = new EventCollection;
        $serialized = SerializedEventCollection::fromEvents($events);

        $this->assertSame(serialize($events), $serialized->asString());
        $this->assertEquals($events, $serialized->events());

        $fromString = SerializedEventCollection::fromString($serialized->asString());

        $this->assertNotNull($fromString);
        $this->assertEquals($events, $fromString->events());
    }

    public function testCannotBeCreatedFromAStringThatIsNotASerializedCollectionOfEvents(): void
    {
        $this->assertNull(SerializedEventCollection::fromString(''));
        $this->assertNull(SerializedEventCollection::fromString('not-a-serialized-collection-of-events'));
        $this->assertNull(SerializedEventCollection::fromString(serialize(new stdClass)));
    }

    public function testHasNoEventsWhenTheyCannotBeUnserialized(): void
    {
        $serialized = SerializedEventCollection::fromString(
            substr(SerializedEventCollection::fromEvents(new EventCollection)->asString(), 0, -1),
        );

        $this->assertNotNull($serialized);
        $this->assertNull($serialized->events());
    }
}
