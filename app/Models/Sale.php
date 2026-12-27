<?php

namespace App\Models;

class Sale extends TransactionLine
{
    public function isPaid(): bool
    {
        return true;
    }
}
