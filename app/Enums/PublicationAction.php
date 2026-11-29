<?php

namespace App\Enums;

enum PublicationAction: string
{
    case Publish  = 'publish';
    case Rollback = 'rollback';
}
