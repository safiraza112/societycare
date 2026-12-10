<?php

namespace App\Enums;

enum AttachmentKind: string
{
    case Evidence = 'evidence';
    case CompletionProof = 'completion_proof';
}
