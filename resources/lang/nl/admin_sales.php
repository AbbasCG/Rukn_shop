<?php

// Admin: bestellingen, retouren, reviews en contactberichten (verkoop & klantenservice).
return [
    'payment_methods' => [
        'cod' => 'Betalen bij levering',
        'mollie' => 'Online (Mollie)',
        'mock' => 'Testbetaling',
    ],

    'orders' => [
        'summary' => '{0} Nog geen bestellingen|{1} 1 bestelling|[2,*] :count bestellingen',
        'filtered_summary' => ':count gevonden met je filters',
        'all' => 'Alle',
        'status_tabs' => 'Filter op status',
        'export_hint' => 'Een spreadsheet met bestellingen voor je boekhouding. Bij "Alle" worden geannuleerde bestellingen weggelaten.',
        'items' => 'Artikelen',
        'items_count' => '{1} 1 artikel|[2,*] :count artikelen',
        'more_items' => '+ nog :count',
        'quick_view' => 'Snel bekijken',
        'close_quick_view' => 'Snelle weergave sluiten',
        'quick_status' => 'Status wijzigen',
        'ship_to' => 'Verzenden naar',
        'search_label' => 'Bestellingen zoeken',
        'date_range' => 'Besteldatum',
        'cancelled_hint' => 'Bij annuleren gaan de artikelen terug op voorraad.',
    ],

    'order' => [
        'back' => 'Alle bestellingen',
        'email_customer' => 'Klant mailen',
        'cancel' => 'Bestelling annuleren',
        'cancel_confirm' => 'Deze bestelling annuleren? De artikelen gaan terug op voorraad en de klant krijgt geen e-mail.',
        'items_count' => '{1} 1 artikel|[2,*] :count artikelen',
        'discount' => 'Korting',
        'discount_code' => 'Korting (code :code)',
        'customer' => 'Klant',
        'guest_checkout' => 'Besteld als gast',
        'account' => 'Klantaccount',
        'contact' => 'Contact',
        'shipping_address' => 'Verzendadres',
        'payment' => 'Betaling',
        'paid_on' => 'Betaald op :date',
        'reference' => 'Referentie',
        'language' => 'Besteld in',
        'status_and_shipping' => 'Status & verzending',
        'status_hint' => 'Opslaan met status Verzonden stuurt de verzendmail één keer.',
        'documents' => 'Documenten',
        'invoice_pending' => 'Het factuurnummer wordt toegekend zodra de bestelling betaald of verzonden is.',
        'activity' => 'Activiteit',
        'events' => [
            'placed' => 'Bestelling geplaatst',
            'paid' => 'Betaling ontvangen',
            'invoiced' => 'Factuur :number aangemaakt',
            'shipped' => 'Verzonden',
            'delivered' => 'Bezorgd',
            'review_requested' => 'Reviewverzoek gemaild',
            'return' => 'Creditnota :number geregistreerd',
            'refunded' => 'Creditnota :number terugbetaald',
        ],
        'returns_summary' => '{0} Nog geen retouren|{1} 1 retour geregistreerd|[2,*] :count retouren geregistreerd',
    ],

    'reviews' => [
        'view_product' => 'Bekijk in winkel',
    ],

    'messages' => [
        'summary' => '{0} Alles gelezen|{1} 1 ongelezen bericht|[2,*] :count ongelezen berichten',
        'list_label' => 'Berichten',
        'select_prompt' => 'Kies een bericht om het hier te lezen.',
        'received' => 'Ontvangen',
        'language' => 'Taal',
    ],
];
