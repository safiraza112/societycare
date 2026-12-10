<?php

namespace App\Enums;

enum TimelineEntryType: string
{
    case Comment = 'comment';
    case StatusChange = 'status_change';
    case Assignment = 'assignment';
    case System = 'system';
}
