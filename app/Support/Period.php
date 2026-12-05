<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Filter periode dari query string:
 *   mode=harian&date=2026-12-04
 *   mode=bulanan&month=2026-12
 *   mode=rentang&from=2026-12-01&to=2026-12-31
 */
final class Period
{
    public function __construct(
        public readonly string $mode,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    public static function fromRequest(Request $request, string $defaultMode = 'bulanan'): self
    {
        $mode = in_array($request->query('mode'), ['harian', 'bulanan', 'rentang'], true)
            ? $request->query('mode')
            : $defaultMode;

        $parse = function (?string $value, CarbonImmutable $fallback): CarbonImmutable {
            try {
                return $value ? CarbonImmutable::parse($value) : $fallback;
            } catch (\Throwable) {
                return $fallback;
            }
        };

        $today = CarbonImmutable::today();

        return match ($mode) {
            'harian' => new self($mode, $d = $parse($request->query('date'), $today)->startOfDay(), $d->endOfDay()),
            'rentang' => (function () use ($parse, $request, $today, $mode) {
                $from = $parse($request->query('from'), $today->startOfMonth())->startOfDay();
                $to = $parse($request->query('to'), $today)->endOfDay();

                return $from->greaterThan($to) ? new self($mode, $to->startOfDay(), $from->endOfDay()) : new self($mode, $from, $to);
            })(),
            default => new self('bulanan', $m = $parse($request->query('month') ? $request->query('month').'-01' : null, $today)->startOfMonth(), $m->endOfMonth()),
        };
    }

    public function label(): string
    {
        return match ($this->mode) {
            'harian' => tanggal($this->from, 'l, j F Y'),
            'bulanan' => tanggal($this->from, 'F Y'),
            default => tanggal($this->from).' – '.tanggal($this->to),
        };
    }

    /** Parameter query untuk link export / pagination. */
    public function query(): array
    {
        return match ($this->mode) {
            'harian' => ['mode' => 'harian', 'date' => $this->from->toDateString()],
            'bulanan' => ['mode' => 'bulanan', 'month' => $this->from->format('Y-m')],
            default => ['mode' => 'rentang', 'from' => $this->from->toDateString(), 'to' => $this->to->toDateString()],
        };
    }

    public function fileSuffix(): string
    {
        return $this->from->format('Ymd').($this->from->isSameDay($this->to) ? '' : '-'.$this->to->format('Ymd'));
    }
}
