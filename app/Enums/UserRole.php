<?php

namespace App\Enums;

/**
 * The two kinds of account (users.role).
 */
enum UserRole: string
{
    case Borrower = 'borrower';
    case Owner = 'owner';
}
