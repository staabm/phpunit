<?php declare(strict_types=1);
/*
 * This file is part of PHPUnit.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace PHPUnit\Event\Telemetry;

use function serialize;
use function unserialize;
use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

#[CoversClass(Info::class)]
#[Small]
#[Group('event-system')]
#[Group('event-system/value-objects')]
final class InfoTest extends TestCase
{
    /**
     * @return non-empty-array<non-empty-string, array{Closure(Info): mixed}>
     */
    public static function accessors(): array
    {
        return [
            'time'                       => [static fn (Info $info): mixed => $info->time()],
            'memoryUsage'                => [static fn (Info $info): mixed => $info->memoryUsage()],
            'peakMemoryUsage'            => [static fn (Info $info): mixed => $info->peakMemoryUsage()],
            'durationSinceStart'         => [static fn (Info $info): mixed => $info->durationSinceStart()],
            'memoryUsageSinceStart'      => [static fn (Info $info): mixed => $info->memoryUsageSinceStart()],
            'durationSincePrevious'      => [static fn (Info $info): mixed => $info->durationSincePrevious()],
            'memoryUsageSincePrevious'   => [static fn (Info $info): mixed => $info->memoryUsageSincePrevious()],
            'garbageCollectorStatus'     => [static fn (Info $info): mixed => $info->garbageCollectorStatus()],
            'userCpuTime'                => [static fn (Info $info): mixed => $info->userCpuTime()],
            'systemCpuTime'              => [static fn (Info $info): mixed => $info->systemCpuTime()],
            'totalCpuTime'               => [static fn (Info $info): mixed => $info->totalCpuTime()],
            'userCpuTimeSinceStart'      => [static fn (Info $info): mixed => $info->userCpuTimeSinceStart()],
            'systemCpuTimeSinceStart'    => [static fn (Info $info): mixed => $info->systemCpuTimeSinceStart()],
            'totalCpuTimeSinceStart'     => [static fn (Info $info): mixed => $info->totalCpuTimeSinceStart()],
            'userCpuTimeSincePrevious'   => [static fn (Info $info): mixed => $info->userCpuTimeSincePrevious()],
            'systemCpuTimeSincePrevious' => [static fn (Info $info): mixed => $info->systemCpuTimeSincePrevious()],
            'totalCpuTimeSincePrevious'  => [static fn (Info $info): mixed => $info->totalCpuTimeSincePrevious()],
            'processId'                  => [static fn (Info $info): mixed => $info->processId()],
            'asString'                   => [static fn (Info $info): mixed => $info->asString()],
        ];
    }

    public function testHasTime(): void
    {
        $this->assertInstanceOf(HRTime::class, $this->info()->time());
    }

    public function testHasMemoryUsage(): void
    {
        $this->assertInstanceOf(MemoryUsage::class, $this->info()->memoryUsage());
    }

    public function testHasPeakMemoryUsage(): void
    {
        $this->assertInstanceOf(MemoryUsage::class, $this->info()->peakMemoryUsage());
    }

    public function testHasDurationSinceStart(): void
    {
        $this->assertSame(0, $this->info()->durationSinceStart()->nanoseconds());
    }

    public function testHasDurationSincePrevious(): void
    {
        $this->assertSame(0, $this->info()->durationSincePrevious()->nanoseconds());
    }

    public function testHasMemoryUsageSinceStart(): void
    {
        $this->assertSame(0, $this->info()->memoryUsageSinceStart()->bytes());
    }

    public function testHasMemoryUsageSincePrevious(): void
    {
        $this->assertSame(0, $this->info()->memoryUsageSincePrevious()->bytes());
    }

    public function testHasProcessId(): void
    {
        $this->assertSame(12345, $this->info()->processId());
    }

    public function testHasGarbageCollectorStatus(): void
    {
        $this->assertInstanceOf(GarbageCollectorStatus::class, $this->info()->garbageCollectorStatus());
    }

    public function testHasUserCpuTime(): void
    {
        $this->assertInstanceOf(CpuTime::class, $this->info()->userCpuTime());
    }

    public function testHasSystemCpuTime(): void
    {
        $this->assertInstanceOf(CpuTime::class, $this->info()->systemCpuTime());
    }

    public function testHasTotalCpuTime(): void
    {
        $this->assertInstanceOf(CpuTime::class, $this->info()->totalCpuTime());
    }

    public function testHasUserCpuTimeSinceStart(): void
    {
        $this->assertSame(0, $this->info()->userCpuTimeSinceStart()->nanoseconds());
        $this->assertSame(0, $this->info()->userCpuTimeSinceStart()->seconds());
    }

    public function testHasSystemCpuTimeSinceStart(): void
    {
        $this->assertSame(0, $this->info()->systemCpuTimeSinceStart()->nanoseconds());
        $this->assertSame(0, $this->info()->systemCpuTimeSinceStart()->seconds());
    }

    public function testHasTotalCpuTimeSinceStart(): void
    {
        $this->assertSame(0, $this->info()->totalCpuTimeSinceStart()->nanoseconds());
        $this->assertSame(0, $this->info()->totalCpuTimeSinceStart()->seconds());
    }

    public function testHasUserCpuTimeSincePrevious(): void
    {
        $this->assertSame(0, $this->info()->userCpuTimeSincePrevious()->nanoseconds());
        $this->assertSame(0, $this->info()->userCpuTimeSincePrevious()->seconds());
    }

    public function testHasSystemCpuTimeSincePrevious(): void
    {
        $this->assertSame(0, $this->info()->systemCpuTimeSincePrevious()->nanoseconds());
        $this->assertSame(0, $this->info()->systemCpuTimeSincePrevious()->seconds());
    }

    public function testHasTotalCpuTimeSincePrevious(): void
    {
        $this->assertSame(0, $this->info()->totalCpuTimeSincePrevious()->nanoseconds());
        $this->assertSame(0, $this->info()->totalCpuTimeSincePrevious()->seconds());
    }

    public function testCanBeFormattedAsString(): void
    {
        $this->assertStringMatchesFormat(
            '[00:00:00.000000000 / 00:00:00.000000000] [%d bytes]',
            $this->info()->asString(),
        );
    }

    /**
     * @param Closure(Info): mixed $accessor
     */
    #[DataProvider('accessors')]
    public function testCanBeSerializedAndUnserialized(Closure $accessor): void
    {
        $info         = $this->infoWithDistinctValues();
        $unserialized = unserialize(serialize($info));

        $this->assertInstanceOf(Info::class, $unserialized);
        $this->assertEquals($accessor($info), $accessor($unserialized));
        $this->assertEquals($accessor($info), $accessor($unserialized));
    }

    #[DataProvider('accessors')]
    public function testCanBeSerializedAgainAfterItWasUnserialized(Closure $accessor): void
    {
        $info         = $this->infoWithDistinctValues();
        $unserialized = unserialize(serialize(unserialize(serialize($info))));

        $this->assertInstanceOf(Info::class, $unserialized);
        $this->assertEquals($accessor($info), $accessor($unserialized));
    }

    private function infoWithDistinctValues(): Info
    {
        return new Info(
            new Snapshot(
                HRTime::fromSecondsAndNanoseconds(1, 2),
                MemoryUsage::fromBytes(3),
                MemoryUsage::fromBytes(4),
                new GarbageCollectorStatus(5, 6, 7, 8, 9.1, 10.2, 11.3, 12.4, true, false, true, 13),
                CpuTime::fromSecondsAndNanoseconds(14, 15),
                CpuTime::fromSecondsAndNanoseconds(16, 17),
                CpuTime::fromSecondsAndNanoseconds(18, 19),
            ),
            Duration::fromSecondsAndNanoseconds(20, 21),
            MemoryUsage::fromBytes(-22),
            Duration::fromSecondsAndNanoseconds(23, 24),
            MemoryUsage::fromBytes(-25),
            CpuTime::fromSecondsAndNanoseconds(26, 27),
            CpuTime::fromSecondsAndNanoseconds(28, 29),
            CpuTime::fromSecondsAndNanoseconds(30, 31),
            CpuTime::fromSecondsAndNanoseconds(32, 33),
            CpuTime::fromSecondsAndNanoseconds(34, 35),
            CpuTime::fromSecondsAndNanoseconds(36, 37),
            38,
        );
    }

    private function info(): Info
    {
        $current = $this->telemetrySystem()->snapshot();

        return new Info(
            $current,
            $current->time()->duration($current->time()),
            $current->memoryUsage()->diff($current->memoryUsage()),
            $current->time()->duration($current->time()),
            $current->memoryUsage()->diff($current->memoryUsage()),
            $current->userCpuTime()->diff($current->userCpuTime()),
            $current->systemCpuTime()->diff($current->systemCpuTime()),
            $current->totalCpuTime()->diff($current->totalCpuTime()),
            $current->userCpuTime()->diff($current->userCpuTime()),
            $current->systemCpuTime()->diff($current->systemCpuTime()),
            $current->totalCpuTime()->diff($current->totalCpuTime()),
            12345,
        );
    }

    private function telemetrySystem(): System
    {
        return new System(
            new SystemStopWatch,
            new SystemMemoryMeter,
            new SystemGarbageCollectorStatusProvider,
            new SystemCpuTimeMeter,
        );
    }
}
