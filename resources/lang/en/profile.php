<?php

return [
    'avatar_upload_failed' => 'Your photo could not be uploaded. Please try again later.',
    'title' => 'My Profile',
    'subtitle' => 'Manage your personal information and account settings.',
    'status' => 'Your profile has been updated.',

    'avatar' => [
        'label' => 'Upload a square image (JPG, PNG, WEBP). Max 5 MB.',
        'button' => 'Change photo',
    ],

    'labels' => [
        'full_name' => 'Full name',
        'email_address' => 'Email address',
        'phone' => 'Phone',
        'customer_type' => 'Customer type',
        'address_line_1' => 'Address line 1',
        'address_line_2' => 'Address line 2',
        'postal_code' => 'Postal code',
        'city' => 'City',
        'country' => 'Country',
    ],

    'placeholders' => [
        'full_name' => 'Enter your full name',
        'email_address' => 'your.email@example.com',
        'phone' => '0687722197',
        'customer_type' => 'Select type',
        'address_line_1' => 'Street address',
        'address_line_2' => 'Apartment, floor, etc. (optional)',
        'postal_code' => '12345',
        'city' => 'Your city',
        'country' => 'Your country',
    ],

    'options' => [
        'select_type' => 'Select type',
        'personal' => 'Personal',
        'business' => 'Business',
    ],

    'preferences' => [
        'title' => 'Account preferences',
        'newsletter' => 'I want to receive news and offers',
    ],

    'actions' => [
        'save_changes' => 'Save changes',
        'cancel' => 'Cancel',
        'save_password' => 'Save password',
        'delete_account' => 'Delete Account',
    ],

    'password' => [
        'title' => 'Update Password',
        'subtitle' => 'Keep your account secure with a strong password.',
        'current_label' => 'Current password',
        'new_label' => 'New password',
        'confirm_label' => 'Confirm password',
        'updated' => 'Saved.',
    ],

    'delete' => [
        'title' => 'Delete Account',
        'subtitle' => 'This action is permanent. Please confirm with your password.',
        'confirm_title' => 'Are you sure?',
        'confirm_message' => 'Once deleted, your data cannot be recovered.',
        'password_label' => 'Password',
        'confirm_button' => 'Delete Account',
        'cancel_button' => 'Cancel',
    ],

    // Account dashboard (redesign).
    'eyebrow' => 'My account',
    'hello' => 'Hello, :name',
    'member_since' => 'Member since :date',
    'avatar_alt' => 'Profile photo of :name',
    'avatar_preview' => 'New photo selected. Save your changes to use it.',
    'nav' => [
        'label' => 'Account sections',
        'personal' => 'Personal details',
        'address' => 'Address',
        'preferences' => 'Preferences',
        'password' => 'Password',
        'two_factor' => 'Two-step verification',
        'orders' => 'My orders',
        'delete' => 'Delete account',
        'logout' => 'Log out',
    ],
    'sections' => [
        'personal_text' => 'Your name, photo and how we can reach you.',
        'address_title' => 'Delivery address',
        'address_text' => 'We use this to fill in checkout for you.',
        'preferences_text' => 'Choose which emails you would like to receive.',
        'orders_title' => 'My orders',
        'orders_text' => 'See the status and details of every order you placed.',
        'orders_cta' => 'View my orders',
        'danger_title' => 'Danger zone',
    ],
];
