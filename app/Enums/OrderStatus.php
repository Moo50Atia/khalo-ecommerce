<?php

namespace App\Enums;

enum OrderStatus: string
{
    // Phase 1 confirmed lifecycle statuses
    case AWAITING_APPROVAL = 'awaiting_approval';
    case PREPARING = 'preparing';
    case READY_FOR_DELIVERY = 'ready_for_delivery';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
    case CANCELED = 'canceled';
    case REJECTED = 'rejected';

    // Legacy statuses retained for existing database rows until Sprint 6/7 migration
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_APPROVAL => 'في انتظار الموافقة',
            self::PREPARING => 'جاري التجهيز',
            self::READY_FOR_DELIVERY => 'جاهز للتوصيل',
            self::SHIPPED => 'تم الشحن',
            self::DELIVERED => 'تم التسليم',
            self::CANCELED => 'تم الإلغاء',
            self::REJECTED => 'تم رفض الطلب',
            self::PENDING => 'معلق',
            self::PROCESSING => 'قيد المعالجة',
            self::REFUNDED => 'مسترد',
        };
    }

    public function canCustomerCancel(): bool
    {
        return $this === self::AWAITING_APPROVAL;
    }

    public function canAdminCancel(): bool
    {
        return in_array($this, [
            self::AWAITING_APPROVAL,
            self::PREPARING,
            self::READY_FOR_DELIVERY,
            self::PROCESSING,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::DELIVERED,
            self::CANCELED,
            self::REJECTED,
            self::REFUNDED,
        ], true);
    }

    /**
     * @return list<self>
     */
    public static function phaseOneCases(): array
    {
        return [
            self::AWAITING_APPROVAL,
            self::PREPARING,
            self::READY_FOR_DELIVERY,
            self::SHIPPED,
            self::DELIVERED,
            self::CANCELED,
            self::REJECTED,
        ];
    }
}
