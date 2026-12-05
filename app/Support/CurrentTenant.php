<?php

namespace App\Support;

class CurrentTenant
{

  private ?int $id = null;

  public function set(?int $id): void
  {
    $this->id = $id;
  }

  public function id(): ?int
  {
    return $this->id;
  }
}
