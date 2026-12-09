<?php

declare(strict_types=1);

namespace App\Model;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
}
