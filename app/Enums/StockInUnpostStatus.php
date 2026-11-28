<?php

namespace App\Enums;

enum StockInUnpostStatus: string
{
  case Pending  = "Pending";
  case Approved = "Approved";
  case Rejected = "Rejected";
}
