<?php

namespace App\Exceptions;

use RuntimeException;

/** Business-rule violation. Controllers turn this into a flash error. */
class ErpException extends RuntimeException
{
}
