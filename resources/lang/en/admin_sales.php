<?php

// Admin: orders, returns, reviews and contact messages (sales & customer service).
return [
    'payment_methods' => [
        'cod' => 'Pay on delivery',
        'mollie' => 'Online (Mollie)',
        'mock' => 'Test payment',
    ],

    'orders' => [
        'summary' => '{0} No orders yet|{1} 1 order|[2,*] :count orders',
        'filtered_summary' => ':count matching your filters',
        'all' => 'All',
        'status_tabs' => 'Filter by status',
        'export_hint' => 'A spreadsheet of orders for your bookkeeping. Cancelled orders are left out when you pick "All".',
        'items' => 'Items',
        'items_count' => '{1} 1 item|[2,*] :count items',
        'more_items' => '+ :count more',
        'quick_view' => 'Quick view',
        'close_quick_view' => 'Close quick view',
        'quick_status' => 'Change status',
        'ship_to' => 'Ship to',
        'search_label' => 'Search orders',
        'date_range' => 'Order date',
        'cancelled_hint' => 'Cancelling puts the items back in stock.',
    ],

    'order' => [
        'back' => 'All orders',
        'email_customer' => 'Email customer',
        'cancel' => 'Cancel order',
        'cancel_confirm' => 'Cancel this order? The items go back in stock and the customer is not emailed.',
        'items_count' => '{1} 1 item|[2,*] :count items',
        'discount' => 'Discount',
        'discount_code' => 'Discount (code :code)',
        'customer' => 'Customer',
        'guest_checkout' => 'Guest checkout',
        'account' => 'Customer account',
        'contact' => 'Contact',
        'shipping_address' => 'Shipping address',
        'payment' => 'Payment',
        'paid_on' => 'Paid on :date',
        'reference' => 'Reference',
        'language' => 'Ordered in',
        'status_and_shipping' => 'Status & shipping',
        'status_hint' => 'Saving with status Shipped sends the shipping email once.',
        'documents' => 'Documents',
        'invoice_pending' => 'The invoice number is assigned once the order is paid or shipped.',
        'activity' => 'Activity',
        'events' => [
            'placed' => 'Order placed',
            'paid' => 'Payment received',
            'invoiced' => 'Invoice :number created',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'review_requested' => 'Review request emailed',
            'return' => 'Credit note :number registered',
            'refunded' => 'Credit note :number refunded',
        ],
        'returns_summary' => '{0} No returns yet|{1} 1 return registered|[2,*] :count returns registered',
    ],

    'reviews' => [
        'view_product' => 'View in shop',
    ],

    'messages' => [
        'summary' => '{0} Everything read|{1} 1 unread message|[2,*] :count unread messages',
        'list_label' => 'Messages',
        'select_prompt' => 'Choose a message to read it here.',
        'received' => 'Received',
        'language' => 'Language',
    ],
];
