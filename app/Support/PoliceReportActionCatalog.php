<?php

namespace App\Support;

use App\Models\PoliceReport;
use Illuminate\Support\Facades\Schema;

class PoliceReportActionCatalog
{
    public const DELIVERY_STATUS_NOT_SENT = 'not_sent';

    public const DELIVERY_STATUS_SENT_TO_ADDRESS = 'sent_to_address';

    /**
     * @return array{suggested: string, available: list<string>}
     */
    public function selectionFor(PoliceReport $report): array
    {
        $category = config('police_report_actions.mapping.'.$report->category, []);
        $selection = $category['subcategories'][$report->subcategory] ?? $category['default'] ?? [
            'suggested' => 'investigation',
            'available' => ['investigation', 'no_action'],
        ];
        $available = $selection['available'];

        if ($this->isSchemaReady() && $report->actions()->whereIn('type', $this->ticketTypes())->exists()) {
            $available = array_values(array_diff($available, $this->ticketTypes()));
        }

        return [
            'suggested' => in_array($selection['suggested'], $available, true) ? $selection['suggested'] : ($available[0] ?? 'no_action'),
            'available' => $available,
        ];
    }

    /**
     * @return list<string>
     */
    public function ticketTypes(): array
    {
        return collect(config('police_report_actions.types', []))
            ->filter(fn (array $settings): bool => $settings['ticket'])
            ->keys()
            ->all();
    }

    public function isTicketType(string $type): bool
    {
        return (bool) config('police_report_actions.types.'.$type.'.ticket', false);
    }

    public function isSchemaReady(): bool
    {
        return Schema::hasTable('police_report_actions')
            && Schema::hasTable('police_report_action_histories')
            && Schema::hasTable('police_report_action_attachments');
    }

    public function initialStatus(string $type): string
    {
        return (string) config('police_report_actions.types.'.$type.'.initial_status', 'recorded');
    }

    public function deliveryStatus(string $type, string $status): string
    {
        if (! $this->isTicketType($type)) {
            return $status;
        }

        return in_array($status, [
            self::DELIVERY_STATUS_NOT_SENT,
            self::DELIVERY_STATUS_SENT_TO_ADDRESS,
        ], true) ? $status : self::DELIVERY_STATUS_NOT_SENT;
    }

    /**
     * @return list<string>
     */
    public function nextStatuses(string $type, string $status): array
    {
        $status = $this->deliveryStatus($type, $status);

        return config('police_report_actions.types.'.$type.'.transitions.'.$status, []);
    }
}
