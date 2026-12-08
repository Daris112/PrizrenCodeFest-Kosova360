<?php

$community = require __DIR__.'/community.php';

return [
    'form' => ['subcategory' => $community['filters']['subcategory'], 'choose_subcategory' => $community['filters']['choose_subcategory'], 'locality' => $community['form']['locality'], 'locality_help' => $community['form']['locality_help'], 'street' => $community['form']['street'], 'incident_time' => $community['form']['incident_time'], 'report_language' => 'Bildirim dili (isteğe bağlı)', 'detect_report_language' => 'Bildirim metninden algıla', 'report_language_help' => 'Bildirimde kullanılan dili seçin veya otomatik algılamayı bırakın. Bu, web sitesi dilinizden bağımsızdır.', 'invalid_subcategory' => $community['filters']['invalid_subcategory'], 'invalid_details' => $community['filters']['invalid_details']],
    'subcategories' => $community['subcategories'],
    'details' => ['yes' => 'Evet', 'no' => 'Hayır'] + $community['details'],
    'staff' => ['subcategory' => $community['staff_filters']['subcategory'], 'category_statistics' => $community['staff_filters']['category_statistics'], 'no_statistics' => $community['staff_filters']['no_statistics'], 'locality' => $community['staff_filters']['locality'], 'street' => $community['staff_filters']['street']],
];
