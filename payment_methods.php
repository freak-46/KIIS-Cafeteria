<?php
// Single place to control which payment methods exist.
// To turn one on later, just change 'enabled' to true (and add its payment flow in checkout.php).
$payment_methods = [
    'cash' => [
        'label'   => 'Cash',
        'desc'    => 'Pay at the counter when you pick up',
        'icon'    => '💴',
        'enabled' => true,
    ],
    'card' => [
        'label'   => 'Credit card',
        'desc'    => 'Coming soon',
        'icon'    => '💳',
        'enabled' => false,
    ],
    'paypay' => [
        'label'   => 'PayPay',
        'desc'    => 'Coming soon',
        'icon'    => '📱',
        'enabled' => false,
    ],
    'ic' => [
        'label'   => 'IC card',
        'desc'    => 'Coming soon',
        'icon'    => '🎫',
        'enabled' => false,
    ],
];