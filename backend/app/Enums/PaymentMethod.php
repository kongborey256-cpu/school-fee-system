<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case OnlineSimulated = 'online_simulated';
    case Cash = 'cash';
}
