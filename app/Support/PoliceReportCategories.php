<?php

namespace App\Support;

class PoliceReportCategories
{
    /** @var array<string, array<string, string>> */
    public const SUBCATEGORIES = [
        'traffic_violations' => [
            'illegal_parking' => 'illegal_parking', 'reckless_driving' => 'reckless_driving',
            'dangerous_driving' => 'dangerous_driving', 'blocking_crossing' => 'blocking_crossing',
            'blocking_sidewalk' => 'blocking_sidewalk', 'disabled_parking' => 'disabled_parking',
            'blocking_emergency_access' => 'blocking_emergency_access', 'dangerous_obstruction' => 'dangerous_obstruction',
            'other_traffic' => 'other_traffic',
        ],
        'theft_property' => [
            'theft' => 'theft', 'attempted_theft' => 'attempted_theft', 'burglary' => 'burglary',
            'vehicle_theft' => 'vehicle_theft', 'property_damage' => 'property_damage', 'vandalism' => 'vandalism',
            'other_property' => 'other_property',
        ],
        'public_disturbance' => [
            'public_disorder' => 'public_disorder', 'noise_disturbance' => 'noise_disturbance',
            'physical_altercation' => 'physical_altercation', 'threatening_behaviour' => 'threatening_behaviour',
            'harassment' => 'harassment', 'other_disturbance' => 'other_disturbance',
        ],
        'suspicious_activity' => [
            'public_activity' => 'public_activity', 'suspicious_vehicle' => 'suspicious_vehicle',
            'property_activity' => 'property_activity', 'other_suspicious' => 'other_suspicious',
        ],
        'threats_harassment' => [
            'verbal_threats' => 'verbal_threats', 'harassment' => 'harassment',
            'intimidation' => 'intimidation', 'other_threat' => 'other_threat',
        ],
        'other' => ['general_incident' => 'general_incident'],
        'theft' => ['theft' => 'theft'], 'vandalism' => ['vandalism' => 'vandalism'],
        'traffic_related' => ['other_traffic' => 'other_traffic'], 'fraud_scam' => ['general_incident' => 'general_incident'],
        'cybercrime' => ['general_incident' => 'general_incident'],
    ];

    /** @return array<string, string> */
    public static function for(string $category): array
    {
        return self::SUBCATEGORIES[$category] ?? [];
    }
}
