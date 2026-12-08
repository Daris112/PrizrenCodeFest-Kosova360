<?php

return [
    'types' => [
        'traffic_ticket' => [
            'ticket' => true,
            'initial_status' => 'not_sent',
            'transitions' => [
                'not_sent' => ['sent_to_address'],
                'sent_to_address' => [],
            ],
        ],
        'address_notice' => [
            'ticket' => true,
            'initial_status' => 'not_sent',
            'transitions' => [
                'not_sent' => ['sent_to_address'],
                'sent_to_address' => [],
            ],
        ],
        'patrol_request' => [
            'ticket' => false,
            'initial_status' => 'requested',
            'transitions' => [
                'requested' => ['under_review', 'completed', 'cancelled'],
                'under_review' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ],
        ],
        'warning' => [
            'ticket' => false,
            'initial_status' => 'recorded',
            'transitions' => [
                'recorded' => ['under_review', 'completed', 'cancelled'],
                'under_review' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ],
        ],
        'investigation' => [
            'ticket' => false,
            'initial_status' => 'recorded',
            'transitions' => [
                'recorded' => ['under_review', 'completed', 'cancelled'],
                'under_review' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ],
        ],
        'no_action' => [
            'ticket' => false,
            'initial_status' => 'recorded',
            'transitions' => [
                'recorded' => ['under_review', 'completed', 'cancelled'],
                'under_review' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ],
        ],
    ],
    'mapping' => [
        'traffic_violations' => [
            'default' => ['suggested' => 'investigation', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
            'subcategories' => [
                'illegal_parking' => ['suggested' => 'traffic_ticket', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
                'reckless_driving' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'traffic_ticket', 'investigation', 'warning', 'no_action']],
                'dangerous_driving' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'traffic_ticket', 'investigation', 'warning', 'no_action']],
                'blocking_crossing' => ['suggested' => 'traffic_ticket', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
                'blocking_sidewalk' => ['suggested' => 'traffic_ticket', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
                'disabled_parking' => ['suggested' => 'traffic_ticket', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
                'blocking_emergency_access' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'traffic_ticket', 'investigation', 'warning', 'no_action']],
                'dangerous_obstruction' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'traffic_ticket', 'investigation', 'warning', 'no_action']],
                'other_traffic' => ['suggested' => 'investigation', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
            ],
        ],
        'traffic_related' => [
            'default' => ['suggested' => 'investigation', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
            'subcategories' => [
                'other_traffic' => ['suggested' => 'investigation', 'available' => ['traffic_ticket', 'patrol_request', 'warning', 'investigation', 'no_action']],
            ],
        ],
        'fraud_scam' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'address_notice', 'warning', 'no_action']],
        ],
        'public_disturbance' => [
            'default' => ['suggested' => 'warning', 'available' => ['warning', 'investigation', 'patrol_request', 'no_action']],
            'subcategories' => [
                'public_disorder' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'investigation', 'warning', 'no_action']],
                'noise_disturbance' => ['suggested' => 'warning', 'available' => ['warning', 'address_notice', 'investigation', 'no_action']],
                'physical_altercation' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'investigation', 'warning', 'no_action']],
                'threatening_behaviour' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'investigation', 'warning', 'no_action']],
                'harassment' => ['suggested' => 'investigation', 'available' => ['investigation', 'address_notice', 'warning', 'no_action']],
                'other_disturbance' => ['suggested' => 'warning', 'available' => ['warning', 'investigation', 'patrol_request', 'no_action']],
            ],
        ],
        'suspicious_activity' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'patrol_request', 'warning', 'no_action']],
        ],
        'theft' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'patrol_request', 'no_action']],
        ],
        'theft_property' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'patrol_request', 'no_action']],
        ],
        'vandalism' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'patrol_request', 'warning', 'no_action']],
        ],
        'threats_harassment' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'warning', 'patrol_request', 'no_action']],
            'subcategories' => [
                'verbal_threats' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'investigation', 'warning', 'no_action']],
                'harassment' => ['suggested' => 'investigation', 'available' => ['investigation', 'address_notice', 'warning', 'no_action']],
                'intimidation' => ['suggested' => 'patrol_request', 'available' => ['patrol_request', 'investigation', 'warning', 'no_action']],
                'other_threat' => ['suggested' => 'investigation', 'available' => ['investigation', 'warning', 'patrol_request', 'no_action']],
            ],
        ],
        'cybercrime' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'warning', 'no_action']],
        ],
        'other' => [
            'default' => ['suggested' => 'investigation', 'available' => ['investigation', 'warning', 'no_action']],
        ],
    ],
];
