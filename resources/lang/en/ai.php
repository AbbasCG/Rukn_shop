<?php

return [
    'writer' => [
        'button' => 'Write it for me',
        'title' => 'Product writer',
        'intro' => 'Writes the name, both descriptions and the specifications in Dutch, English and Arabic, from your notes and the product photos. Review them before saving.',
        'notes' => 'Your notes about the product',
        'notes_placeholder' => 'For example: navy linen abaya, loose cut, wide sleeves, sizes 52 to 60, for summer and work.',
        'write_all' => 'Write in all three languages',
        'write_all_note' => 'The new text replaces the current texts in all three languages.',
        'complete_title' => 'Fill in the missing languages',
        'complete_help' => 'Translates what you wrote into: :languages. The notes above are optional here.',
        'complete_none' => 'First write the name and short description in at least one language.',
        'complete_all_done' => 'All three languages are written. To rewrite them, use "Write in all three languages".',
        'complete' => 'Fill in missing',
        'photos' => '{0} No photos yet: it writes from the text only.|{1} It uses one of the product photos.|[2,*] It uses :count of the product photos.',
        'cancel' => 'Cancel',
        'writing' => 'Writing…',
        'done' => 'The texts are filled in. Check each language in the tabs, edit, then save the product.',
        'errors' => [
            'failed' => 'Writing failed. Please try again in a moment.',
            'busy' => 'The service is busy. Please try again in a minute.',
            'refused' => 'The writer could not handle this request. Change the notes and try again.',
            'unreadable' => 'The answer was incomplete. Please try again.',
            'daily_limit' => 'Today\'s limit of AI requests is reached. You can try again tomorrow.',
            'nothing_to_complete' => 'No language is missing, or none is written yet.',
        ],
    ],
];
