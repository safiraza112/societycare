<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidStatusTransitionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('app.flash.invalid_transition'));
    }
}
