<?php

return [
    'new_order' => [
        'title' => 'New order',
        'body' => 'New order #:id from :name.',
    ],
    'order_status' => [
        'title' => 'Order status updated',
        'body' => 'Your order #:id is now :status.',
    ],
    'return_reminder' => [
        'title' => 'Return reminder',
        'body' => ':book is due in :days days.',
        'body_before' => '{1} :book is due in :days day.|[2,*] :book is due in :days days.',
        'body_today' => ':book is due today.',
        'body_overdue' => '{1} :book is :days day overdue.|[2,*] :book is :days days overdue.',
    ],
    'status' => [
        'preparing' => 'preparing',
        'sent' => 'sent',
        'received' => 'received',
        'returned' => 'returned',
    ],
];