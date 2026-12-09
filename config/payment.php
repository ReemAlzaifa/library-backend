<?php

return [

    // معلومات حساب المكتبة (placeholders — القيم الحقيقية من .env)
    'account' => [
        'provider' => env('PAYMENT_ACCOUNT_PROVIDER', 'Sham Cash'),
        'number' => env('PAYMENT_ACCOUNT_NUMBER', '0000000000'),
        'holder' => env('PAYMENT_ACCOUNT_HOLDER', 'ReadRelay Library'),
        'instructions' => [
            'en' => env('PAYMENT_INSTRUCTIONS_EN', 'Transfer the total amount to the account above, then upload the transfer receipt as a PDF.'),
            'ar' => env('PAYMENT_INSTRUCTIONS_AR', 'حوّل المبلغ الإجمالي إلى الحساب أعلاه، ثم ارفع إثبات التحويل بصيغة PDF.'),
        ],
    ],

    // الحد الأقصى لحجم إثبات الدفع بالكيلوبايت (5MB)
    'proof_max_kb' => 5120,

];