<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised by the Stock Logic when a stock change is not allowed.
 * The message is shown to the staff member as it is.
 */
class StockException extends RuntimeException
{
    public static function insufficient(): self
    {
        return new self('Insufficient stock for this stock-out');
    }

    public static function wouldBeNegative(string $productName): self
    {
        return new self('This change would make the stock of '.$productName.' negative');
    }
}
