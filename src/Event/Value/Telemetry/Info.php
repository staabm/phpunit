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

use function sprintf;

/**
 * @immutable
 *
 * @phpstan-type PackedInfo array{int, int, int, int, int, int, int, int, float, float, float, float, bool, bool, bool, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, int, non-negative-int}
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise for PHPUnit
 */
final readonly class Info
{
    private Snapshot $current;
    private Duration $durationSinceStart;
    private MemoryUsage $memorySinceStart;
    private Duration $durationSincePrevious;
    private MemoryUsage $memorySincePrevious;
    private CpuTime $userCpuTimeSinceStart;
    private CpuTime $systemCpuTimeSinceStart;
    private CpuTime $totalCpuTimeSinceStart;
    private CpuTime $userCpuTimeSincePrevious;
    private CpuTime $systemCpuTimeSincePrevious;
    private CpuTime $totalCpuTimeSincePrevious;

    /**
     * @var non-negative-int
     */
    private int $processId;

    /**
     * What __serialize() returned, when the object was unserialized; none of
     * the properties above, except for the process ID, is initialized then.
     *
     * @var ?PackedInfo
     */
    private ?array $packed;

    /**
     * @param non-negative-int $processId
     *
     * @internal This method is not covered by the backward compatibility promise for PHPUnit
     */
    public function __construct(Snapshot $current, Duration $durationSinceStart, MemoryUsage $memorySinceStart, Duration $durationSincePrevious, MemoryUsage $memorySincePrevious, CpuTime $userCpuTimeSinceStart, CpuTime $systemCpuTimeSinceStart, CpuTime $totalCpuTimeSinceStart, CpuTime $userCpuTimeSincePrevious, CpuTime $systemCpuTimeSincePrevious, CpuTime $totalCpuTimeSincePrevious, int $processId)
    {
        $this->current                    = $current;
        $this->durationSinceStart         = $durationSinceStart;
        $this->memorySinceStart           = $memorySinceStart;
        $this->durationSincePrevious      = $durationSincePrevious;
        $this->memorySincePrevious        = $memorySincePrevious;
        $this->userCpuTimeSinceStart      = $userCpuTimeSinceStart;
        $this->systemCpuTimeSinceStart    = $systemCpuTimeSinceStart;
        $this->totalCpuTimeSinceStart     = $totalCpuTimeSinceStart;
        $this->userCpuTimeSincePrevious   = $userCpuTimeSincePrevious;
        $this->systemCpuTimeSincePrevious = $systemCpuTimeSincePrevious;
        $this->totalCpuTimeSincePrevious  = $totalCpuTimeSincePrevious;
        $this->processId                  = $processId;
        $this->packed                     = null;
    }

    /**
     * The events of a test that runs in a child process are transported to the
     * main process in serialized form. The telemetry information is a flat list
     * of scalars there, not an object graph that repeats the names of its
     * classes and properties for every single event.
     *
     * Hardly any subscriber asks for more than the time, so the objects are not
     * created when an event is unserialized, but when they are asked for.
     *
     * @return PackedInfo
     */
    public function __serialize(): array
    {
        if ($this->packed !== null) {
            return $this->packed;
        }

        $garbageCollectorStatus = $this->current->garbageCollectorStatus();

        return [
            $this->current->time()->seconds(),
            $this->current->time()->nanoseconds(),
            $this->current->memoryUsage()->bytes(),
            $this->current->peakMemoryUsage()->bytes(),
            $garbageCollectorStatus->runs(),
            $garbageCollectorStatus->collected(),
            $garbageCollectorStatus->threshold(),
            $garbageCollectorStatus->roots(),
            $garbageCollectorStatus->applicationTime(),
            $garbageCollectorStatus->collectorTime(),
            $garbageCollectorStatus->destructorTime(),
            $garbageCollectorStatus->freeTime(),
            $garbageCollectorStatus->isRunning(),
            $garbageCollectorStatus->isProtected(),
            $garbageCollectorStatus->isFull(),
            $garbageCollectorStatus->bufferSize(),
            $this->current->userCpuTime()->seconds(),
            $this->current->userCpuTime()->nanoseconds(),
            $this->current->systemCpuTime()->seconds(),
            $this->current->systemCpuTime()->nanoseconds(),
            $this->current->totalCpuTime()->seconds(),
            $this->current->totalCpuTime()->nanoseconds(),
            $this->durationSinceStart->seconds(),
            $this->durationSinceStart->nanoseconds(),
            $this->memorySinceStart->bytes(),
            $this->durationSincePrevious->seconds(),
            $this->durationSincePrevious->nanoseconds(),
            $this->memorySincePrevious->bytes(),
            $this->userCpuTimeSinceStart->seconds(),
            $this->userCpuTimeSinceStart->nanoseconds(),
            $this->systemCpuTimeSinceStart->seconds(),
            $this->systemCpuTimeSinceStart->nanoseconds(),
            $this->totalCpuTimeSinceStart->seconds(),
            $this->totalCpuTimeSinceStart->nanoseconds(),
            $this->userCpuTimeSincePrevious->seconds(),
            $this->userCpuTimeSincePrevious->nanoseconds(),
            $this->systemCpuTimeSincePrevious->seconds(),
            $this->systemCpuTimeSincePrevious->nanoseconds(),
            $this->totalCpuTimeSincePrevious->seconds(),
            $this->totalCpuTimeSincePrevious->nanoseconds(),
            $this->processId,
        ];
    }

    /**
     * @param PackedInfo $data
     */
    public function __unserialize(array $data): void
    {
        $this->packed    = $data;
        $this->processId = $data[40];
    }

    public function time(): HRTime
    {
        if ($this->packed !== null) {
            return HRTime::fromSecondsAndNanoseconds($this->packed[0], $this->packed[1]);
        }

        return $this->current->time();
    }

    public function memoryUsage(): MemoryUsage
    {
        if ($this->packed !== null) {
            return MemoryUsage::fromBytes($this->packed[2]);
        }

        return $this->current->memoryUsage();
    }

    public function peakMemoryUsage(): MemoryUsage
    {
        if ($this->packed !== null) {
            return MemoryUsage::fromBytes($this->packed[3]);
        }

        return $this->current->peakMemoryUsage();
    }

    public function durationSinceStart(): Duration
    {
        if ($this->packed !== null) {
            return Duration::fromSecondsAndNanoseconds($this->packed[22], $this->packed[23]);
        }

        return $this->durationSinceStart;
    }

    public function memoryUsageSinceStart(): MemoryUsage
    {
        if ($this->packed !== null) {
            return MemoryUsage::fromBytes($this->packed[24]);
        }

        return $this->memorySinceStart;
    }

    public function durationSincePrevious(): Duration
    {
        if ($this->packed !== null) {
            return Duration::fromSecondsAndNanoseconds($this->packed[25], $this->packed[26]);
        }

        return $this->durationSincePrevious;
    }

    public function memoryUsageSincePrevious(): MemoryUsage
    {
        if ($this->packed !== null) {
            return MemoryUsage::fromBytes($this->packed[27]);
        }

        return $this->memorySincePrevious;
    }

    public function garbageCollectorStatus(): GarbageCollectorStatus
    {
        if ($this->packed !== null) {
            return new GarbageCollectorStatus(
                $this->packed[4],
                $this->packed[5],
                $this->packed[6],
                $this->packed[7],
                $this->packed[8],
                $this->packed[9],
                $this->packed[10],
                $this->packed[11],
                $this->packed[12],
                $this->packed[13],
                $this->packed[14],
                $this->packed[15],
            );
        }

        return $this->current->garbageCollectorStatus();
    }

    public function userCpuTime(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[16], $this->packed[17]);
        }

        return $this->current->userCpuTime();
    }

    public function systemCpuTime(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[18], $this->packed[19]);
        }

        return $this->current->systemCpuTime();
    }

    public function totalCpuTime(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[20], $this->packed[21]);
        }

        return $this->current->totalCpuTime();
    }

    public function userCpuTimeSinceStart(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[28], $this->packed[29]);
        }

        return $this->userCpuTimeSinceStart;
    }

    public function systemCpuTimeSinceStart(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[30], $this->packed[31]);
        }

        return $this->systemCpuTimeSinceStart;
    }

    public function totalCpuTimeSinceStart(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[32], $this->packed[33]);
        }

        return $this->totalCpuTimeSinceStart;
    }

    public function userCpuTimeSincePrevious(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[34], $this->packed[35]);
        }

        return $this->userCpuTimeSincePrevious;
    }

    public function systemCpuTimeSincePrevious(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[36], $this->packed[37]);
        }

        return $this->systemCpuTimeSincePrevious;
    }

    public function totalCpuTimeSincePrevious(): CpuTime
    {
        if ($this->packed !== null) {
            return CpuTime::fromSecondsAndNanoseconds($this->packed[38], $this->packed[39]);
        }

        return $this->totalCpuTimeSincePrevious;
    }

    /**
     * The ID of the process in which the event was emitted, or 0 when it
     * could not be determined.
     *
     * An event is not always processed in the process that emitted it: the
     * events of a test that runs in process isolation, or in a worker process
     * of a parallel test run, are emitted in that process and replayed in the
     * main process afterwards. A subscriber that has to act in the process
     * that runs the test — and that is registered in both processes, or in
     * the main process only — compares this ID with getmypid() to tell the
     * events of its own process from the replayed ones.
     *
     * @return non-negative-int
     */
    public function processId(): int
    {
        return $this->processId;
    }

    public function asString(): string
    {
        return sprintf(
            '[%s / %s] [%d bytes]',
            $this->durationSinceStart()->asString(),
            $this->durationSincePrevious()->asString(),
            $this->peakMemoryUsage()->bytes(),
        );
    }
}
