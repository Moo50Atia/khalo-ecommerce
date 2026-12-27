<?php

return [
    'statuses' => [
        'awaiting_approval' => 'في انتظار الموافقة',
        'preparing' => 'جاري التجهيز',
        'ready_for_delivery' => 'جاهز للتوصيل',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التسليم',
        'canceled' => 'تم الإلغاء',
        'rejected' => 'تم رفض الطلب',
        'pending' => 'معلق',
        'processing' => 'قيد المعالجة',
        'refunded' => 'مسترد',
    ],

    'actions' => [
        'submit' => 'إرسال الطلب',
        'approve' => 'الموافقة على الطلب وبدء التجهيز',
        'reject' => 'رفض الطلب',
        'cancel' => 'إلغاء الطلب',
        'mark_ready' => 'جاهز للتوصيل',
        'mark_shipped' => 'تم الشحن',
        'mark_delivered' => 'تم التسليم',
        'print_summary' => 'طباعة ملخص الطلب',
    ],

    'messages' => [
        'submitted' => 'تم إرسال طلبك بنجاح وهو الآن في انتظار موافقة الإدارة.',
        'canceled_by_customer' => 'تم إلغاء الطلب بنجاح وإعادة الكمية إلى المخزون.',
        'cannot_cancel_after_approval' => 'لا يمكن إلغاء الطلب بعد موافقة الإدارة عليه.',
        'cannot_approve_canceled' => 'لا يمكن الموافقة على طلب تم إلغاؤه بالفعل.',
        'cannot_delete_submitted' => 'لا يمكن حذف الطلبات المُرسلة من لوحة التحكم.',
        'duplicate_submission' => 'تم استلام هذا الطلب مسبقًا.',
        'not_found' => 'لم نعثر على الطلب المطلوب.',
    ],
];
