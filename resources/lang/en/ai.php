<?php

return [
    'writer' => [
        'button' => 'Write it for me',
        'title' => 'Product writer',
        'intro' => 'Write a few notes about the product and the name, both descriptions and the specifications are written from your notes and the product photos. Review them before saving.',
        'notes' => 'Your notes about the product',
        'notes_placeholder' => 'For example: navy linen abaya, loose cut, wide sleeves, sizes 52 to 60, for summer and work.',
        'language' => 'Language of the texts',
        'languages' => ['nl' => 'Dutch', 'en' => 'English', 'ar' => 'Arabic'],
        'photos' => '{0} No photos yet: it writes from your notes only.|{1} It uses one of the product photos.|[2,*] It uses :count of the product photos.',
        'replace_note' => 'The new text replaces the name, descriptions and specifications currently in the form.',
        'cancel' => 'Cancel',
        'write' => 'Write',
        'writing' => 'Writing…',
        'done' => 'The fields are filled in. Review and edit them, then save the product.',
        'errors' => [
            'failed' => 'Writing failed. Please try again in a moment.',
            'busy' => 'The service is busy. Please try again in a minute.',
            'refused' => 'The writer could not handle this request. Change the notes and try again.',
            'unreadable' => 'The answer was incomplete. Please try again.',
            'daily_limit' => 'Today\'s limit of AI requests is reached. You can try again tomorrow.',
        ],
    ],
];
