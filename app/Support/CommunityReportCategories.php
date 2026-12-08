<?php

namespace App\Support;

class CommunityReportCategories
{
    /** @var array<string, array<string, string>> */
    public const SUBCATEGORIES = [
        'roads-transportation' => ['damaged_roads' => 'damaged_roads', 'potholes' => 'potholes', 'damaged_sidewalks' => 'damaged_sidewalks', 'road_signs' => 'road_signs', 'traffic_lights' => 'traffic_lights', 'dangerous_intersections' => 'dangerous_intersections', 'blocked_roads' => 'blocked_roads', 'poor_road_lighting' => 'poor_road_lighting', 'pedestrian_crossings' => 'pedestrian_crossings', 'other_roads' => 'other_roads'],
        'street-lighting-electricity' => ['streetlights' => 'streetlights', 'damaged_electrical_infrastructure' => 'damaged_electrical_infrastructure', 'exposed_cables' => 'exposed_cables', 'electricity_supply' => 'electricity_supply', 'missing_public_lighting' => 'missing_public_lighting', 'other_electricity' => 'other_electricity'],
        'waste-cleanliness' => ['illegal_waste_dumping' => 'illegal_waste_dumping', 'overflowing_containers' => 'overflowing_containers', 'uncollected_garbage' => 'uncollected_garbage', 'dirty_public_areas' => 'dirty_public_areas', 'construction_dumping' => 'construction_dumping', 'pollution' => 'pollution', 'other_cleanliness' => 'other_cleanliness'],
        'water-sewage' => ['water_interruptions' => 'water_interruptions', 'water_leaks' => 'water_leaks', 'damaged_water_pipes' => 'damaged_water_pipes', 'sewage_problems' => 'sewage_problems', 'blocked_drains' => 'blocked_drains', 'flooding' => 'flooding', 'contaminated_water' => 'contaminated_water', 'other_water' => 'other_water'],
        'parks-public-spaces' => ['damaged_parks' => 'damaged_parks', 'playground_equipment' => 'playground_equipment', 'broken_benches' => 'broken_benches', 'damaged_public_facilities' => 'damaged_public_facilities', 'unsafe_public_spaces' => 'unsafe_public_spaces', 'green_area_maintenance' => 'green_area_maintenance', 'sports_facilities' => 'sports_facilities', 'other_public_space' => 'other_public_space'],
        'buildings-infrastructure' => ['public_buildings' => 'public_buildings', 'public_stairs' => 'public_stairs', 'public_walls' => 'public_walls', 'unsafe_structures' => 'unsafe_structures', 'bus_stops' => 'bus_stops', 'public_property' => 'public_property', 'other_infrastructure' => 'other_infrastructure'],
        'environment-nature' => ['air_pollution' => 'air_pollution', 'water_pollution' => 'water_pollution', 'tree_cutting' => 'tree_cutting', 'damaged_green_areas' => 'damaged_green_areas', 'environmental_contamination' => 'environmental_contamination', 'river_maintenance' => 'river_maintenance', 'other_environment' => 'other_environment'],
        'public-services' => ['waste_collection' => 'waste_collection', 'public_transport' => 'public_transport', 'public_facility_maintenance' => 'public_facility_maintenance', 'local_services' => 'local_services', 'other_services' => 'other_services'],
        'animals-welfare' => ['stray_animals' => 'stray_animals', 'injured_animals' => 'injured_animals', 'animal_welfare' => 'animal_welfare', 'unsafe_animal_situation' => 'unsafe_animal_situation', 'other_animals' => 'other_animals'],
        'other-community' => ['other_community_problem' => 'other_community_problem'],
        'damaged-roads' => ['damaged_roads' => 'damaged_roads', 'potholes' => 'potholes', 'other_roads' => 'other_roads'],
        'broken-streetlights' => ['streetlights' => 'streetlights', 'missing_public_lighting' => 'missing_public_lighting'],
        'waste-dumping' => ['illegal_waste_dumping' => 'illegal_waste_dumping', 'uncollected_garbage' => 'uncollected_garbage'],
        'water-supply' => ['water_interruptions' => 'water_interruptions', 'water_leaks' => 'water_leaks'],
        'sewage-drainage' => ['sewage_problems' => 'sewage_problems', 'blocked_drains' => 'blocked_drains', 'flooding' => 'flooding'],
        'parks-playgrounds' => ['damaged_parks' => 'damaged_parks', 'playground_equipment' => 'playground_equipment'],
        'public-infrastructure' => ['public_buildings' => 'public_buildings', 'unsafe_structures' => 'unsafe_structures'],
        'environmental' => ['air_pollution' => 'air_pollution', 'water_pollution' => 'water_pollution'],
        'public-space' => ['damaged_public_facilities' => 'damaged_public_facilities', 'green_area_maintenance' => 'green_area_maintenance'],
        'other-municipal' => ['other_community_problem' => 'other_community_problem'],
    ];

    /** @var array<string, list<string>> */
    public const DETAIL_FIELDS = [
        'roads-transportation' => ['affected_road_users', 'road_blocked', 'detail_observations'],
        'damaged-roads' => ['affected_road_users', 'road_blocked', 'detail_observations'],
        'street-lighting-electricity' => ['affected_lights_count', 'area_affected', 'problem_duration', 'detail_observations'],
        'broken-streetlights' => ['affected_lights_count', 'area_affected', 'problem_duration', 'detail_observations'],
        'waste-cleanliness' => ['waste_type', 'affected_area_size', 'nearby_public_places', 'detail_observations'],
        'waste-dumping' => ['waste_type', 'affected_area_size', 'nearby_public_places', 'detail_observations'],
        'water-sewage' => ['water_problem_type', 'problem_ongoing', 'nearby_properties_affected', 'detail_observations'],
        'water-supply' => ['water_problem_type', 'problem_ongoing', 'nearby_properties_affected', 'detail_observations'],
        'sewage-drainage' => ['water_problem_type', 'problem_ongoing', 'nearby_properties_affected', 'detail_observations'],
        'parks-public-spaces' => ['facility_type', 'area_accessible', 'safety_concern', 'detail_observations'],
        'parks-playgrounds' => ['facility_type', 'area_accessible', 'safety_concern', 'detail_observations'],
        'buildings-infrastructure' => ['facility_type', 'area_accessible', 'safety_concern', 'detail_observations'],
        'public-infrastructure' => ['facility_type', 'area_accessible', 'safety_concern', 'detail_observations'],
        'environment-nature' => ['affected_area_size', 'problem_duration', 'detail_observations'],
        'environmental' => ['affected_area_size', 'problem_duration', 'detail_observations'],
        'public-services' => ['service_type', 'problem_duration', 'detail_observations'],
        'public-space' => ['facility_type', 'area_accessible', 'safety_concern', 'detail_observations'],
        'animals-welfare' => ['animal_safety_concern', 'animal_location_context', 'detail_observations'],
        'other-community' => ['detail_observations'],
        'other-municipal' => ['detail_observations'],
    ];

    /** @return array<string, string> */
    public static function subcategories(string $category): array
    {
        return self::SUBCATEGORIES[$category] ?? [];
    }

    /** @return list<string> */
    public static function detailFields(string $category): array
    {
        return self::DETAIL_FIELDS[$category] ?? ['detail_observations'];
    }
}
