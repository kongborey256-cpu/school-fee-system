<?php

namespace App\Enums;

enum StudentFeeStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
}
