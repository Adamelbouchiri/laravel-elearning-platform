<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Coach = 'coach';

    /** Stored as "user", the name the first version used. */
    case Student = 'user';
}
