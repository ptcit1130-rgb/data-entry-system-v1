<?php

namespace App\Enums;

enum StockAdjustmentItemStatus: string
{
  case Active   = 'Active';
  case Inactive = 'Inactive';
}
