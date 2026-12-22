<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

/**
 * Where a reader stands in the bytes of its stream.
 *
 * @internal
 */
enum StreamPlace
{
    /**
     * At the start, where a byte order mark may still be arriving.
     */
    case Opening;

    /**
     * Past the start, with the last byte read not a carriage return ending a line.
     */
    case Reading;

    /**
     * Just past a carriage return that ended a line, which a line feed right
     * after it belongs to.
     */
    case AfterReturn;
}
