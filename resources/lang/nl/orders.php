<?php

return [
    'title' => 'Mijn Bestellingen',
    'subtitle' => 'Bekijk je recente aankopen en hun status.',

    'empty' => [
        'title' => 'Je hebt nog geen bestellingen geplaatst.',
        'subtitle' => 'Begin met winkelen om je bestellingen hier te zien.',
        'button' => 'Start met winkelen',
    ],

    'table' => [
        'order_number' => 'Bestelling #',
        'date' => 'Datum',
        'total' => 'Totaal',
        'status' => 'Status',
        'actions' => 'Acties',
    ],

    'status' => [
        'pending' => 'In behandeling',
        'paid' => 'Betaald',
        'processing' => 'Verwerking',
        'shipped' => 'Verzonden',
        'delivered' => 'Bezorgd',
        'cancelled' => 'Geannuleerd',
        'refunded' => 'Terugbetaald',
    ],

    'actions' => [
        'view_details' => 'Details bekijken',
        'back_to_orders' => 'Terug naar mijn bestellingen',
        'back_to_profile' => 'Terug naar profiel',
        'continue_shopping' => 'Verder winkelen',
    ],

    'details' => [
        'title' => 'Besteldetails',
        'summary' => 'Besteloverzicht',
        'shipping_info' => 'Verzendgegevens',
        'items' => 'Bestellingsitems',
        'status_tracking' => 'Bestelstatus',
        'notes' => 'Bestelopmerkingen',
    ],

    'summary' => [
        'subtotal' => 'Subtotaal',
        'shipping' => 'Verzending',
        'tax' => 'Belasting',
        'discount' => 'Korting',
        'total' => 'Totaal',
        'payment_method' => 'Betalingsmethode',
        'payment_status' => 'Betalingsstatus',
    ],

    'shipping' => [
        'name' => 'Naam',
        'address' => 'Adres',
        'postal_code' => 'Postcode',
        'city' => 'Plaats',
        'country' => 'Land',
        'phone' => 'Telefoonnummer',
    ],

    'items' => [
        'product' => 'Product',
        'product_unavailable' => 'Product niet beschikbaar',
        'sku' => 'Artikelcode',
        'quantity' => 'Hoeveelheid',
        'price_per_unit' => 'Prijs per stuk',
        'item_total' => 'Totaal item',
        'no_items' => 'Geen items gevonden in deze bestelling.',
    ],

    'tracking' => [
        'title' => 'Bestelstatus',
        'live_tracking' => 'Live tracking',
        'current_status' => 'Huidige status',
        'in_progress' => 'In behandeling',
        'update_message' => 'We zullen je op de hoogte brengen wanneer je bestelling naar de volgende stap gaat.',
        'steps' => [
            'pending' => 'In behandeling',
            'paid' => 'Betaald',
            'processing' => 'Verwerking',
            'shipped' => 'Verzonden',
            'delivered' => 'Bezorgd',
        ],
    ],

    'confirmation' => [
        'thank_you' => 'Bedankt voor je bestelling!',
        'received' => 'Je bestelling is ontvangen en wordt nu verwerkt.',
        'summary' => 'Besteloverzicht',
        'order_number' => 'Bestelling #',
    ],
    'lookup' => [
        'title' => 'Mijn bestelling vinden',
        'subtitle' => 'Vul je bestelnummer en het e-mailadres in dat je bij het afrekenen hebt gebruikt.',
        'number' => 'Bestelnummer',
        'number_placeholder' => 'bijv. 000123',
        'email' => 'E-mailadres',
        'submit' => 'Toon mijn bestelling',
        'not_found' => 'We konden geen bestelling vinden met dit nummer en e-mailadres.',
    ],
    'guest' => [
        'save_link' => 'Bewaar deze pagina: via deze link bekijk je je bestelling zonder account. We hebben hem ook naar :email gestuurd.',
        'find_later' => 'Link kwijt? Je vindt je bestelling met het bestelnummer en je e-mailadres.',
        'find_link' => 'Mijn bestelling vinden',
        'create_account' => 'Al je bestellingen op één plek? Maak een account aan met hetzelfde e-mailadres.',
    ],
    'tracking' => [
        'title' => 'Verzending',
        'shipped_on' => 'Verzonden op :date',
        'number' => 'Track & trace-code',
        'carrier_number' => 'Track & trace-code :carrier',
        'track' => 'Volg je pakket',
        'no_tracking' => 'Dit pakket wordt zonder track & trace-code verzonden.',
    ],
    'progress' => [
        'label' => 'Voortgang van je bestelling',
        'placed' => 'Besteld',
        'processing' => 'In voorbereiding',
        'shipped' => 'Onderweg',
        'delivered' => 'Bezorgd',
        'cancelled' => 'Deze bestelling is geannuleerd.',
        'refunded' => 'Deze bestelling is terugbetaald.',
    ],
    'payment_state' => [
        'paid' => 'Betaald',
        'open' => 'Wacht op betaling',
        'pending' => 'Wacht op betaling',
        'authorized' => 'Geautoriseerd',
        'failed' => 'Betaling mislukt',
        'expired' => 'Verlopen',
        'canceled' => 'Geannuleerd',
        'cancelled' => 'Geannuleerd',
        'refunded' => 'Terugbetaald',
        'cod' => 'Betalen bij bezorging',
    ],
    'thanks' => [
        'eyebrow' => 'Bestelling bevestigd',
        'next_title' => 'Hoe gaat het verder?',
        'next_email' => 'Er is een bevestiging onderweg naar :email.',
        'next_prepare' => 'We maken je bestelling met zorg klaar en pakken haar in.',
        'next_ship' => 'Je krijgt een e-mail zodra ze is verzonden.',
        'items' => 'Je artikelen',
    ],
    'account' => [
        'eyebrow' => 'Mijn account',
        'placed_on' => 'Besteld op :date',
        'more_items' => '+:count meer',
    ],
    'help' => [
        'title' => 'Vragen over je bestelling?',
        'text' => 'Neem contact op en noem bestelnummer :number.',
        'button' => 'Contact opnemen',
    ],
    'lookup_page' => [
        'eyebrow' => 'Status van je bestelling',
        'hint' => 'Het bestelnummer staat in je bevestigingsmail.',
        'account' => 'Heb je een account? Log in om al je bestellingen te zien.',
    ],
];
