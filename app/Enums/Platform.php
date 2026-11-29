<?php

namespace App\Enums;

enum Platform: string
{
    case Mobile = 'mobile';
    case Web    = 'web';
    case All    = 'all';
}
