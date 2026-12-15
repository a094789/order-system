<?php

namespace App\Exceptions;

use RuntimeException;

/** 錢包餘額不足以完成這次扣款 */
class InsufficientBalanceException extends RuntimeException
{
}
