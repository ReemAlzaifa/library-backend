<?php

return [
    'new_order' => [
        'title' => 'طلب جديد',
        'body' => 'طلب جديد رقم :id من :name.',
    ],
    'order_status' => [
        'title' => 'تحديث حالة الطلب',
        'body' => 'طلبك رقم :id أصبح :status.',
    ],
    'return_reminder' => [
        'title' => 'تذكير بالإرجاع',
        'body' => 'موعد إرجاع :book بعد :days يوم.',
        'body_before' => '{1} موعد إرجاع :book بعد :days يوم.|[2,*] موعد إرجاع :book بعد :days أيام.',
        'body_today' => 'موعد إرجاع :book اليوم.',
        'body_overdue' => '{1} إرجاع :book متأخر :days يوم.|[2,*] إرجاع :book متأخر :days أيام.',
    ],
    'status' => [
        'preparing' => 'قيد التجهيز',
        'sent' => 'تم الإرسال',
        'returned' => 'تم الإرجاع',
        'received' => 'تم الاستلام',
    ],
];