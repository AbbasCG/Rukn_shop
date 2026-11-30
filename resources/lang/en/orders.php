<?php

return [
    'title' => 'My Orders',
    'subtitle' => 'View your recent purchases and their status.',

    'empty' => [
        'title' => 'You have not placed any orders yet.',
        'subtitle' => 'Start shopping to see your orders here.',
        'button' => 'Start Shopping',
    ],

    'table' => [
        'order_number' => 'Order #',
        'date' => 'Date',
        'total' => 'Total',
        'status' => 'Status',
        'actions' => 'Actions',
    ],

    'status' => [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
    ],

    'actions' => [
        'view_details' => 'View Details',
        'back_to_orders' => 'Back to My Orders',
        'back_to_profile' => 'Back to Profile',
        'continue_shopping' => 'Continue Shopping',
    ],

    'details' => [
        'title' => 'Order Details',
        'summary' => 'Order Summary',
        'shipping_info' => 'Shipping Information',
        'items' => 'Order Items',
        'status_tracking' => 'Order Status',
        'notes' => 'Order Notes',
    ],

    'summary' => [
        'subtotal' => 'Subtotal',
        'shipping' => 'Shipping',
        'tax' => 'Tax',
        'discount' => 'Discount',
        'total' => 'Total',
        'payment_method' => 'Payment Method',
        'payment_status' => 'Payment Status',
    ],

    'shipping' => [
        'name' => 'Name',
        'address' => 'Address',
        'postal_code' => 'Postal Code',
        'city' => 'City',
        'country' => 'Country',
        'phone' => 'Phone',
    ],

    'items' => [
        'product' => 'Product',
        'product_unavailable' => 'Product unavailable',
        'sku' => 'SKU',
        'quantity' => 'Quantity',
        'price_per_unit' => 'Price per unit',
        'item_total' => 'Item Total',
        'no_items' => 'No items found in this order.',
    ],

    'tracking' => [
        'title' => 'Order Status',
        'live_tracking' => 'Live tracking',
        'current_status' => 'Current status',
        'in_progress' => 'In progress',
        'update_message' => 'We\'ll update you as your order moves to the next step.',
        'steps' => [
            'pending' => 'Pending',
            'paid' => 'Paid',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
        ],
    ],

    'confirmation' => [
        'thank_you' => 'Thank you for your order!',
        'received' => 'Your order has been received and is now being processed.',
        'summary' => 'Order Summary',
        'order_number' => 'Order #',
    ],
    'lookup' => [
        'title' => 'Find my order',
        'subtitle' => 'Enter your order number and the email address you used at checkout.',
        'number' => 'Order number',
        'number_placeholder' => 'e.g. 000123',
        'email' => 'Email address',
        'submit' => 'Show my order',
        'not_found' => 'We could not find an order with this number and email address.',
    ],
    'guest' => [
        'save_link' => 'Save this page: its link is the way to see your order without an account. We also sent it to :email.',
        'find_later' => 'Lost the link? You can find your order with its number and your email.',
        'find_link' => 'Find my order',
        'create_account' => 'Want to see all your orders in one place? Create an account with the same email address.',
    ],
    'tracking' => [
        'title' => 'Shipment',
        'shipped_on' => 'Shipped on :date',
        'number' => 'Tracking number',
        'carrier_number' => ':carrier tracking number',
        'track' => 'Track your parcel',
        'no_tracking' => 'This parcel is sent without a tracking number.',
    ],
    'progress' => [
        'label' => 'Order progress',
        'placed' => 'Order placed',
        'processing' => 'Being prepared',
        'shipped' => 'On its way',
        'delivered' => 'Delivered',
        'cancelled' => 'This order has been cancelled.',
        'refunded' => 'This order has been refunded.',
    ],
    'payment_state' => [
        'paid' => 'Paid',
        'open' => 'Awaiting payment',
        'pending' => 'Awaiting payment',
        'authorized' => 'Authorised',
        'failed' => 'Payment failed',
        'expired' => 'Expired',
        'canceled' => 'Cancelled',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
        'cod' => 'Pay on delivery',
    ],
    'thanks' => [
        'eyebrow' => 'Order confirmed',
        'next_title' => 'What happens next',
        'next_email' => 'A confirmation is on its way to :email.',
        'next_prepare' => 'We prepare and pack your order with care.',
        'next_ship' => 'You receive an email as soon as it ships.',
        'items' => 'Your items',
    ],
    'account' => [
        'eyebrow' => 'My account',
        'placed_on' => 'Placed on :date',
        'more_items' => '+:count more',
    ],
    'help' => [
        'title' => 'Questions about your order?',
        'text' => 'Contact us and mention order :number.',
        'button' => 'Contact us',
    ],
    'lookup_page' => [
        'eyebrow' => 'Order status',
        'hint' => 'You find the order number in your confirmation email.',
        'account' => 'Have an account? Log in to see all your orders.',
    ],
];
