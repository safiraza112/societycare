<?php

namespace App\Exceptions;

use App\Models\Complaint;
use RuntimeException;

/** Thrown when the strict duplicate policy blocks a new complaint. */
class DuplicateComplaintException extends RuntimeException
{
    public function __construct(public readonly Complaint $existing)
    {
        parent::__construct(__('app.flash.duplicate_blocked', ['id' => $existing->tracking_id]));
    }
}
