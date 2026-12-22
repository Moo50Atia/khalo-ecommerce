<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case IN = 'in';
    case OUT = 'out';
    case ADJUSTMENT = 'adjustment';
    case RESTORE = 'restore';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'إضافة مخزون',
            self::OUT => 'خصم مخزون',
            self::ADJUSTMENT => 'تعديل يدوي',
            self::RESTORE => 'إرجاع مخزون',
        };
    }
}
