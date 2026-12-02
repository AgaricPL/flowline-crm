<?php

namespace App\Processes;

use RuntimeException;

class StaleRevisionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This process was changed in another tab. Reload the page.');
    }
}
