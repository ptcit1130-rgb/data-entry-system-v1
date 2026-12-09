<?php

namespace App\Enums;

enum UserRoleStatus: string
{
    case Admin = 'admin';
    case Audit = 'audit';
    case IC    = 'inventory controller';
    case WH    = 'warehouse';
    case SA    = 'super admin';
}
