<?php

namespace App\Models;

class Loan extends TransactionLine
{
    public function isPaid(): bool
    {
        return false;
    }
}
