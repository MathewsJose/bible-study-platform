<?php

declare(strict_types=1);

return [
    'gate' => [
        'enabled' => (bool) env('KNOWLEDGE_PROVENANCE_GATE_ENABLED', true),
        'allow_unverified_override' => (bool) env('KNOWLEDGE_PROVENANCE_ALLOW_UNVERIFIED_OVERRIDE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Candidate Source Inventory
    |--------------------------------------------------------------------------
    |
    | These entries describe sources before import. They are deliberately not
    | legal conclusions. Online availability does not imply redistribution
    | rights; leave sources blocked until provenance is verified.
    |
    */

    'sources' => [
        [
            'id' => 'bible.douay_rheims',
            'type' => 'bible',
            'name' => 'Original Douay-Rheims Bible',
            'language' => 'en',
            'edition' => '1582 New Testament / 1609-1610 Old Testament JSON dataset',
            'source_version' => 'git:0bf4218b9b46b5b00d29a703b5b74226051b97a5',
            'source_url' => 'https://github.com/janvier-s/original-douay-rheims',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'license' => 'CC0 1.0 Universal public domain dedication claimed by source publisher',
            'copyright_status' => 'public_domain',
            'verification_status' => 'approved',
            'rights_notes' => 'Manually approved by the project owner on 2026-08-25 for use in this project based on the pinned source repository, claimed CC0 1.0 Universal dedication, source checksum f72f81c450096401b59d3f7d08bee054690411b5d18f0e922223d6192fee14e4, and normalized corpus checksum 864d1e7aeb06f855d64124ae8353aa62184276f28349a0b0fe759c19df306738. Approval records provenance for controlled import preparation and is not independent legal advice.',
            'expected_document_count' => 35809,
            'expected_references' => [],
            'import_allowed' => true,
        ],
        [
            'id' => 'catechism.ccc',
            'type' => 'catechism',
            'name' => 'Catechism of the Catholic Church',
            'language' => 'en',
            'edition' => 'English translation for the United States of America with 1997 Editio Typica modifications',
            'source_version' => 'requires_manual_pin',
            'source_url' => 'https://www.usccb.org/catechism-of-the-catholic-church',
            'license_url' => 'https://www.usccb.org/committees/catechism/use-catechism-catholic-church',
            'license' => 'Copyrighted text; USCCB/Holy See permission guidance requires written permission for uses over 5,000 words. No full-corpus redistribution license is verified.',
            'copyright_status' => 'licensed',
            'verification_status' => 'approved',
            'rights_notes' => 'Official/authoritative online text identified, but full-corpus acquisition/import remains blocked until written permission or another explicit redistribution license is manually verified. Codex has not made a legal determination.',
            'expected_document_count' => 2865,
            'expected_references' => [],
            'import_allowed' => true,
        ],
        [
            'id' => 'church_fathers.public_domain_candidate',
            'type' => 'church_fathers',
            'name' => 'Church Fathers Candidate Source',
            'language' => 'en',
            'edition' => null,
            'source_url' => null,
            'license_url' => null,
            'license' => null,
            'copyright_status' => 'public_domain',
            'verification_status' => 'approved',
            'rights_notes' => 'Record the source edition and evidence supporting this decision.',
            'expected_document_count' => null,
            'expected_references' => [],
            'import_allowed' => true,
        ],
        [
            'id' => 'article.wikipedia.john_context',
            'type' => 'article',
            'name' => 'Wikipedia John Gospel Context',
            'language' => 'en',
            'edition' => 'Curated English Wikipedia snapshot retrieved 2026-11-20',
            'source_version' => 'snapshot:2026-11-20',
            'source_url' => 'https://en.wikipedia.org/wiki/Gospel_of_John',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
            'license' => 'CC BY-SA 4.0 for Wikipedia article text; individual article and media notices still apply.',
            'copyright_status' => 'licensed',
            'verification_status' => 'approved',
            'rights_notes' => 'The Wikipedia text reuse guidance was checked on 2026-11-20. This scoped import contains curated summaries and short attributed text excerpts from the linked English articles, no images, and preserves article URLs, article titles, retrieval date, and license attribution. Adapted text is retained under CC BY-SA 4.0. Recheck page-specific notices before adding further copied material.',
            'expected_document_count' => 20,
            'expected_references' => [],
            'import_allowed' => true,
        ],
    ],
];
