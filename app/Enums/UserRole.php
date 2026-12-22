<?php

namespace App\Enums;

enum UserRole: string
{
    case CUSTOMER = 'user';
    case ADMIN = 'admin';
    case OWNER = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::CUSTOMER => 'عميل',
            self::ADMIN => 'مشرف',
            self::OWNER => 'مالك المتجر',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this, [self::ADMIN, self::OWNER], true);
    }

    public function isOwner(): bool
    {
        return $this === self::OWNER;
    }
}
