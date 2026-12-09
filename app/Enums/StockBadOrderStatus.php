<?php

namespace App\Enums;

enum StockBadOrderStatus: string
{
    case Active   = "Active";
    case Inactive = "Inactive";
}
