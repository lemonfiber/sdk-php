<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use Lemonfiber\Sdk\Exception\ConfigurationProblem;

/**
 * The most bytes of a live stream the reader holds: in one line, its end not
 * counted; in one event's data, its lines joined with a line feed; and at once,
 * the line being read with the data and name of the event being gathered.
 */
final readonly class StreamLimits
{
    public const int SIXTEEN_MIB = 16 * 1024 * 1024;

    public const int THIRTY_TWO_MIB = 2 * self::SIXTEEN_MIB;

    /**
     * @throws ConfigurationProblem
     */
    public function __construct(
        public int $line = self::SIXTEEN_MIB,
        public int $event = self::SIXTEEN_MIB,
        public int $held = self::THIRTY_TWO_MIB,
    ) {
        foreach (['line' => $line, 'event' => $event, 'held' => $held] as $limit => $bytes) {
            if ($bytes < 0) {
                throw ConfigurationProblem::streamSettingOutOfRange($limit . ' limit', 'bytes', $bytes);
            }
        }
    }
}
