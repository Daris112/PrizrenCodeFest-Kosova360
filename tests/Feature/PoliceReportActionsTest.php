<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Models\User;
use App\Notifications\PoliceReportActionNotification;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PoliceReportActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('array', config('cache.default'));
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->seed(MunicipalitySeeder::class);
    }

    public function test_police_admin_records_a_demo_ticket_with_separate_history_private_evidence_and_notification(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality, [
            'category_details' => ['vehicle_plate' => 'DEMO-PREFILL-01'],
            'street_name' => 'Reporter Private Home',
            'locality_text' => 'Reporter Private Locality',
        ]);
        $attachment = $report->attachments()->create([
            'disk' => 'local',
            'path' => 'private/reports/demo-evidence.png',
            'original_name' => 'demo-evidence.png',
            'mime_type' => 'image/png',
            'size' => 100,
        ]);
        $privateNote = 'STAFF-ONLY ticket note';
        $privatePlate = 'DEMO-PLATE-001';
        $rationale = 'The report supports a fictional demonstration review.';
        $foreignMunicipality = $this->municipality('pej');
        $payload = $this->actionPayload('traffic_ticket', [
            'vehicle_registration' => $privatePlate,
            'confirm_vehicle_registration' => '1',
            'fine_amount' => '25.00',
            'delivery_street' => 'Fictional Delivery Street',
            'delivery_building_number' => '14',
            'delivery_municipality' => 'Prizren',
            'delivery_additional_details' => 'Unit 2',
            'confirm_delivery_address' => '1',
            'evidence_attachment_ids' => [$attachment->id],
            'rationale' => $rationale,
            'internal_note' => $privateNote,
            'municipality_id' => $foreignMunicipality->id,
            'created_by_user_id' => $citizen->id,
            'reference' => 'FORGED-REFERENCE',
            'ticket_key' => 'forged-ticket-key',
            'status' => 'cancelled',
        ]);

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.title'))
            ->assertSee(__('police.actions.types.traffic_ticket'))
            ->assertSee(__('police.actions.report_context'))
            ->assertSee($report->description)
            ->assertSee($report->location_description)
            ->assertSee($report->municipality)
            ->assertSee($attachment->original_name)
            ->assertSee('name="vehicle_registration" value="DEMO-PREFILL-01"', false)
            ->assertSee('name="delivery_street" value=""', false)
            ->assertDontSee('name="delivery_street" value="Reporter Private Home"', false)
            ->assertSee(__('police.tickets.delivery_address'))
            ->assertSee(__('police.actions.issue_ticket'));

        $response = $this->post(route('police.admin.reports.actions.store', $report), $payload);

        $response->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHas('success', __('police.actions.messages.recorded'));
        $action = PoliceReportAction::query()->sole();
        $this->assertDatabaseHas('police_report_actions', [
            'id' => $action->id,
            'police_report_id' => $report->id,
            'municipality_id' => $municipality->id,
            'created_by_user_id' => $administrator->id,
            'type' => 'traffic_ticket',
            'status' => 'not_sent',
            'vehicle_registration' => $privatePlate,
            'recipient_address' => 'Fictional Delivery Street 14, Prizren, Unit 2',
            'report_category' => 'traffic_violations',
            'report_subcategory' => 'illegal_parking',
            'incident_location' => $report->location_description,
            'municipality' => $report->municipality,
        ]);
        $this->assertSame('25.00', $action->fine_amount);
        $this->assertNotSame('DEMO-REFERENCE', $action->reference);
        $this->assertSame((string) $report->id, $action->ticket_key);
        $this->assertStringStartsWith('DEMO-', $action->reference);
        $this->assertDatabaseHas('police_report_action_histories', [
            'police_report_action_id' => $action->id,
            'previous_status' => null,
            'new_status' => 'not_sent',
            'changed_by_user_id' => $administrator->id,
        ]);
        $this->assertDatabaseHas('police_report_action_attachments', [
            'police_report_action_id' => $action->id,
            'police_report_attachment_id' => $attachment->id,
        ]);
        $this->assertDatabaseCount('police_report_updates', 0);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $citizen->id,
            'type' => PoliceReportActionNotification::class,
        ]);

        $notification = $citizen->notifications()->sole();
        $this->assertSame('police_report_action_recorded', $notification->data['event']);
        $this->assertSame($report->reference, $notification->data['reference']);
        $this->assertSame('traffic_ticket', $notification->data['action_type']);
        $this->assertArrayNotHasKey('vehicle_registration', $notification->data);
        $this->assertArrayNotHasKey('fine_amount', $notification->data);
        $this->assertArrayNotHasKey('recipient_address', $notification->data);
        $this->assertArrayNotHasKey('internal_note', $notification->data);

        $this->actingAs($citizen)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertDontSee($action->reference)
            ->assertDontSee($privatePlate)
            ->assertDontSee($privateNote);

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.title'))
            ->assertSee($action->reference)
            ->assertSee($privatePlate)
            ->assertSee('Fictional Delivery Street 14, Prizren, Unit 2')
            ->assertSee($privateNote)
            ->assertSee(__('police.actions.status.not_sent'))
            ->assertSee(__('police.actions.history_title'));

        $this->actingAs($citizen)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(route('police.reports.show', $report), false)
            ->assertSee(__('police.actions.notifications.recorded', [
                'action' => __('police.actions.types.traffic_ticket'),
            ]));

        $this->assertSame(['database'], (new PoliceReportActionNotification($report, $action, false))->via($citizen));
    }

    public function test_replayed_ticket_submission_does_not_create_another_action_history_or_notification(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality);
        $payload = $this->actionPayload('traffic_ticket', [
            'vehicle_registration' => 'DEMO-PLATE-002',
            'confirm_vehicle_registration' => '1',
            'fine_amount' => '40.00',
        ]);

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $payload)
            ->assertRedirect(route('police.reports.show', $report));
        $this->post(route('police.admin.reports.actions.store', $report), $payload)
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHas('success', __('police.actions.messages.already_recorded'));
        $this->from(route('police.reports.show', $report))
            ->post(route('police.admin.reports.actions.store', $report), array_replace($payload, [
                'action_type' => 'warning',
            ]))
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHasErrors([
                'submission_key' => __('police.actions.validation.submission_key_invalid'),
            ]);

        $this->assertDatabaseCount('police_report_actions', 1);
        $this->assertDatabaseCount('police_report_action_histories', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_ticket_creation_requires_a_complete_delivery_address_confirmed_registration_and_valid_demo_amount(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $payload = $this->actionPayload('traffic_ticket');
        $payload = array_replace($payload, [
            'delivery_street' => '',
            'delivery_building_number' => '',
            'delivery_municipality' => '',
            'confirm_delivery_address' => null,
        ]);

        $this->actingAs($administrator)
            ->from(route('police.reports.show', $report))
            ->post(route('police.admin.reports.actions.store', $report), $payload)
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHasErrors([
                'vehicle_registration' => __('police.actions.validation.vehicle_registration_required'),
                'confirm_vehicle_registration' => __('police.actions.validation.vehicle_registration_confirm'),
                'fine_amount' => __('police.actions.validation.fine_amount_required'),
                'delivery_street' => __('police.actions.validation.delivery_street_required'),
                'delivery_building_number' => __('police.actions.validation.delivery_building_number_required'),
                'delivery_municipality' => __('police.actions.validation.delivery_municipality_required'),
                'confirm_delivery_address' => __('police.actions.validation.delivery_address_confirm'),
            ]);

        $this->assertDatabaseCount('police_report_actions', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_address_notice_requires_explicit_recipient_identity_address_and_confirmation(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen', 'name' => 'Report owner only']);
        $report = $this->report($citizen, $municipality, [
            'category' => 'fraud_scam',
            'subcategory' => 'general_incident',
            'street_name' => 'Fictional Demo Street',
            'locality_text' => 'Demo Shadervan',
        ]);
        $payload = $this->actionPayload('address_notice');

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.recipient_warning'))
            ->assertSee('name="recipient_name" value=""', false)
            ->assertSee('name="recipient_address"', false);
        $this->assertStringNotContainsString(
            'Fictional Demo Street, Demo Shadervan, Near the demonstration market crossing, Prizren',
            $this->get(route('police.reports.show', $report))->getContent(),
        );

        $this->post(route('police.admin.reports.actions.store', $report), $payload)
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHasErrors([
                'recipient_name' => __('police.actions.validation.recipient_name_required'),
                'recipient_address' => __('police.actions.validation.recipient_address_required'),
                'confirm_recipient_details' => __('police.actions.validation.recipient_confirm_required'),
            ]);

        $this->assertDatabaseCount('police_report_actions', 0);
    }

    public function test_address_notice_records_only_an_explicitly_confirmed_recipient(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen', 'name' => 'Report owner only']);
        $report = $this->report($citizen, $municipality, [
            'category' => 'fraud_scam',
            'subcategory' => 'general_incident',
        ]);
        $recipientName = 'Fictional recipient record';
        $recipientAddress = 'Demonstration address, Prizren';

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('address_notice', [
                'recipient_name' => $recipientName,
                'recipient_address' => $recipientAddress,
                'confirm_recipient_details' => '1',
            ]))
            ->assertRedirect(route('police.reports.show', $report));

        $action = PoliceReportAction::query()->sole();
        $this->assertSame('address_notice', $action->type);
        $this->assertSame($recipientName, $action->recipient_name);
        $this->assertSame($recipientAddress, $action->recipient_address);
        $this->assertSame((string) $report->id, $action->ticket_key);

        $notification = $citizen->notifications()->sole();
        $this->assertSame('address_notice', $notification->data['action_type']);
        $this->assertArrayNotHasKey('recipient_name', $notification->data);
        $this->assertArrayNotHasKey('recipient_address', $notification->data);

        $this->actingAs($citizen)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertDontSee($recipientName)
            ->assertDontSee($recipientAddress);
    }

    public function test_demo_ticket_references_are_unique_across_reports(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $firstReport = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $secondReport = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $ticketData = [
            'vehicle_registration' => 'DEMO-PLATE-005',
            'confirm_vehicle_registration' => '1',
            'fine_amount' => '35.00',
        ];

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $firstReport), $this->actionPayload('traffic_ticket', $ticketData))
            ->assertRedirect();
        $firstReference = PoliceReportAction::query()->sole()->reference;

        $this->post(route('police.admin.reports.actions.store', $secondReport), $this->actionPayload('traffic_ticket', $ticketData))
            ->assertRedirect();
        $secondReference = PoliceReportAction::query()->latest('id')->firstOrFail()->reference;

        $this->assertNotSame($firstReference, $secondReference);
        $this->assertDatabaseCount('police_report_actions', 2);
    }

    public function test_action_mapping_rejects_ticket_for_ineligible_report_category(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality, [
            'category' => 'theft',
            'subcategory' => 'theft',
        ]);

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.title'))
            ->assertSee(__('police.actions.types.investigation'))
            ->assertDontSee(__('police.actions.types.traffic_ticket'));

        $this->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('traffic_ticket', [
            'vehicle_registration' => 'DEMO-PLATE-003',
            'confirm_vehicle_registration' => '1',
            'fine_amount' => '20.00',
        ]))
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHasErrors([
                'action_type' => __('police.actions.validation.action_not_available'),
            ]);

        $this->assertDatabaseCount('police_report_actions', 0);
    }

    public function test_evidence_from_another_report_cannot_be_attached_to_an_action(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $otherReport = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $foreignAttachment = $otherReport->attachments()->create([
            'disk' => 'local',
            'path' => 'private/other-report.pdf',
            'original_name' => 'other-report.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
        ]);

        $this->actingAs($administrator)
            ->from(route('police.reports.show', $report))
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('traffic_ticket', [
                'vehicle_registration' => 'DEMO-PLATE-004',
                'confirm_vehicle_registration' => '1',
                'fine_amount' => '20.00',
                'evidence_attachment_ids' => [$foreignAttachment->id],
            ]))
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHasErrors([
                'evidence_attachment_ids' => __('police.actions.validation.evidence_must_belong_to_report'),
            ]);

        $this->assertDatabaseCount('police_report_actions', 0);
        $this->assertDatabaseCount('police_report_action_attachments', 0);
    }

    public function test_patrol_request_is_only_a_demo_record_and_does_not_create_a_ticket(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality, [
            'subcategory' => 'dangerous_driving',
        ]);

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('patrol_request'))
            ->assertRedirect(route('police.reports.show', $report));

        $action = PoliceReportAction::query()->sole();
        $this->assertSame('patrol_request', $action->type);
        $this->assertSame('requested', $action->status);
        $this->assertNull($action->ticket_key);
        $this->assertDatabaseCount('police_report_actions', 1);
        $this->assertDatabaseCount('police_report_action_histories', 1);
        $this->assertSame('police_report_action_recorded', $citizen->notifications()->sole()->data['event']);

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.types.patrol_request'))
            ->assertSee(__('police.actions.status.requested'));
    }

    public function test_action_status_changes_record_a_separate_history_and_sanitized_notification(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality, [
            'subcategory' => 'reckless_driving',
        ]);
        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('patrol_request'))
            ->assertRedirect();
        $action = PoliceReportAction::query()->sole();

        $this->patch(route('police.admin.reports.actions.status', [$report, $action]), [
            'status' => 'under_review',
            'explanation' => 'A fictional review status change.',
        ])->assertRedirect(route('police.reports.show', $report));

        $action->refresh();
        $this->assertSame('under_review', $action->status);
        $this->assertDatabaseHas('police_report_action_histories', [
            'police_report_action_id' => $action->id,
            'previous_status' => 'requested',
            'new_status' => 'under_review',
            'changed_by_user_id' => $administrator->id,
            'explanation' => 'A fictional review status change.',
        ]);
        $this->assertDatabaseCount('police_report_updates', 0);

        $notifications = $citizen->notifications()->orderBy('created_at')->get();
        $this->assertCount(2, $notifications);
        $this->assertSame('police_report_action_status_changed', $notifications[1]->data['event']);
        $this->assertSame('under_review', $notifications[1]->data['status']);
        $this->assertArrayNotHasKey('explanation', $notifications[1]->data);
    }

    public function test_police_admin_issues_and_sends_a_ticket_from_ticket_details_without_disclosing_recipient_data(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality);
        $deliveryAddress = 'Fictional <script>alert(1)</script> Street 18, Prizren, Entrance B';
        $privatePlate = 'DEMO-PRIVATE-PLATE';

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('traffic_ticket', [
                'vehicle_registration' => $privatePlate,
                'confirm_vehicle_registration' => '1',
                'fine_amount' => '40.00',
                'delivery_street' => 'Fictional <script>alert(1)</script> Street',
                'delivery_building_number' => '18',
                'delivery_municipality' => 'Prizren',
                'delivery_additional_details' => 'Entrance B',
                'confirm_delivery_address' => '1',
            ]))
            ->assertRedirect(route('police.reports.show', $report));

        $ticket = PoliceReportAction::query()->sole();
        $this->assertSame('not_sent', $ticket->status);
        $this->assertSame($deliveryAddress, $ticket->recipient_address);
        $this->assertDatabaseHas('police_report_action_histories', [
            'police_report_action_id' => $ticket->id,
            'previous_status' => null,
            'new_status' => 'not_sent',
            'changed_by_user_id' => $administrator->id,
        ]);

        $this->get(route('police.admin.tickets.index'))
            ->assertOk()
            ->assertSee($ticket->reference)
            ->assertSee($report->reference)
            ->assertSee(__('police.actions.status.not_sent'))
            ->assertSee(route('police.admin.tickets.show', $ticket), false);

        $this->get(route('police.admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($deliveryAddress)
            ->assertSee($privatePlate)
            ->assertSee($administrator->name)
            ->assertSee(route('police.reports.show', $report), false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('data-confirm-message="'.__('police.tickets.confirm_sent_dialog').'"', false);

        $this->patch(route('police.admin.tickets.status', $ticket), [
            'status' => 'sent_to_address',
            'confirm_sent' => '1',
            'explanation' => 'Delivery confirmed for the demonstration.',
        ])->assertRedirect(route('police.admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('sent_to_address', $ticket->status);
        $this->assertDatabaseHas('police_report_action_histories', [
            'police_report_action_id' => $ticket->id,
            'previous_status' => 'not_sent',
            'new_status' => 'sent_to_address',
            'changed_by_user_id' => $administrator->id,
            'explanation' => 'Delivery confirmed for the demonstration.',
        ]);
        $sentAt = $ticket->histories()->where('new_status', 'sent_to_address')->value('changed_at');
        $this->assertNotNull($sentAt);

        $notifications = $citizen->notifications()->get();
        $this->assertCount(2, $notifications);
        $statusNotification = $notifications->first(
            fn ($notification): bool => $notification->data['event'] === 'police_report_action_status_changed',
        );
        $this->assertNotNull($statusNotification);
        $this->assertSame('sent_to_address', $statusNotification->data['status']);
        $this->assertArrayNotHasKey('recipient_address', $statusNotification->data);
        $this->assertArrayNotHasKey('recipient_name', $statusNotification->data);
        $this->assertArrayNotHasKey('vehicle_registration', $statusNotification->data);

        $this->get(route('police.admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee(__('police.actions.status.sent_to_address'))
            ->assertSee(__('police.tickets.sent_by'))
            ->assertSee($administrator->name);

        $this->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.status.sent_to_address'))
            ->assertSee($deliveryAddress);

        $this->actingAs($citizen)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertDontSee($ticket->reference)
            ->assertDontSee($deliveryAddress)
            ->assertDontSee($privatePlate);
    }

    public function test_ticket_list_filters_by_ticket_reference_category_issue_date_and_delivery_status(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $firstReport = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $secondReport = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        $ticketPayload = [
            'vehicle_registration' => 'DEMO-PLATE-SEARCH',
            'confirm_vehicle_registration' => '1',
            'fine_amount' => '20.00',
        ];

        $this->travelTo('2026-03-10 09:00:00');
        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $firstReport), $this->actionPayload('traffic_ticket', $ticketPayload))
            ->assertRedirect();
        $firstTicket = PoliceReportAction::query()->where('police_report_id', $firstReport->id)->firstOrFail();

        $this->travelTo('2026-03-12 09:00:00');
        $this->post(route('police.admin.reports.actions.store', $secondReport), $this->actionPayload('traffic_ticket', $ticketPayload))
            ->assertRedirect();
        $secondTicket = PoliceReportAction::query()->where('police_report_id', $secondReport->id)->firstOrFail();

        $this->get(route('police.admin.tickets.index', [
            'ticket_reference' => $secondTicket->reference,
            'report_reference' => $secondReport->reference,
            'category' => 'traffic_violations',
            'from' => '2026-03-12',
            'to' => '2026-03-12',
            'status' => 'not_sent',
        ]))
            ->assertOk()
            ->assertSee($secondTicket->reference)
            ->assertDontSee($firstTicket->reference);

        $this->travelBack();
    }

    public function test_ticket_policy_and_routes_restrict_access_to_local_police_admins(): void
    {
        $municipality = $this->municipality('prizren');
        $foreignMunicipality = $this->municipality('pej');

        $this->get(route('police.admin.tickets.index'))->assertRedirect(route('login'));

        $administrator = $this->user('police_admin', $municipality);
        $foreignAdministrator = $this->user('police_admin', $foreignMunicipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('traffic_ticket', [
                'vehicle_registration' => 'DEMO-PLATE-AUTH',
                'confirm_vehicle_registration' => '1',
                'fine_amount' => '20.00',
            ]))
            ->assertRedirect();
        $ticket = PoliceReportAction::query()->sole();
        $foreignReport = $this->report(User::factory()->create(['role' => 'citizen']), $foreignMunicipality);
        $this->actingAs($foreignAdministrator)
            ->post(route('police.admin.reports.actions.store', $foreignReport), $this->actionPayload('traffic_ticket', [
                'vehicle_registration' => 'DEMO-PLATE-FOREIGN',
                'confirm_vehicle_registration' => '1',
                'fine_amount' => '20.00',
            ]))
            ->assertRedirect();
        $foreignTicket = PoliceReportAction::query()->where('police_report_id', $foreignReport->id)->firstOrFail();

        $this->assertTrue(Gate::forUser($administrator)->allows('viewAny', PoliceReportAction::class));
        $this->assertTrue(Gate::forUser($administrator)->allows('view', $ticket));
        $this->assertTrue(Gate::forUser($foreignAdministrator)->allows('viewAny', PoliceReportAction::class));
        $this->assertFalse(Gate::forUser($foreignAdministrator)->allows('view', $ticket));

        $this->actingAs($administrator)
            ->get(route('police.admin.tickets.index'))
            ->assertOk()
            ->assertSee($ticket->reference)
            ->assertDontSee($foreignTicket->reference);

        $unassignedAdministrator = User::factory()->create();
        $unassignedAdministrator->forceFill(['role' => 'police_admin', 'municipality_id' => null])->save();
        $this->assertFalse(Gate::forUser($unassignedAdministrator)->allows('viewAny', PoliceReportAction::class));

        foreach (['police_staff', 'municipal_admin', 'citizen', 'super_admin'] as $role) {
            $user = $role === 'citizen'
                ? User::factory()->create(['role' => $role])
                : $this->user($role, $municipality);

            $this->assertFalse(Gate::forUser($user)->allows('viewAny', PoliceReportAction::class));
            $this->assertFalse(Gate::forUser($user)->allows('view', $ticket));
        }

        $this->actingAs($foreignAdministrator)
            ->get(route('police.admin.tickets.show', $ticket))
            ->assertForbidden();

        $this->patch(route('police.admin.tickets.status', $ticket), [
            'status' => 'sent_to_address',
            'confirm_sent' => '1',
        ])->assertForbidden();

        $this->actingAs($this->user('police_staff', $municipality))
            ->get(route('police.admin.tickets.index'))
            ->assertForbidden();
    }

    public function test_ticket_status_requires_a_valid_transition_confirmation_and_delivery_address(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);

        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('traffic_ticket', [
                'vehicle_registration' => 'DEMO-PLATE-STATUS',
                'confirm_vehicle_registration' => '1',
                'fine_amount' => '20.00',
            ]))
            ->assertRedirect();
        $ticket = PoliceReportAction::query()->sole();

        $this->from(route('police.admin.tickets.show', $ticket))
            ->patch(route('police.admin.tickets.status', $ticket), [
                'status' => 'recorded',
            ])
            ->assertRedirect(route('police.admin.tickets.show', $ticket))
            ->assertSessionHasErrors([
                'status' => __('police.actions.validation.invalid_transition'),
            ]);

        $ticket->update(['recipient_address' => null]);
        $this->from(route('police.admin.tickets.show', $ticket))
            ->patch(route('police.admin.tickets.status', $ticket), [
                'status' => 'sent_to_address',
                'confirm_sent' => '1',
            ])
            ->assertRedirect(route('police.admin.tickets.show', $ticket))
            ->assertSessionHasErrors([
                'status' => __('police.actions.validation.delivery_address_required'),
            ]);

        $this->from(route('police.admin.tickets.show', $ticket))
            ->patch(route('police.admin.tickets.status', $ticket), [
                'status' => 'sent_to_address',
            ])
            ->assertRedirect(route('police.admin.tickets.show', $ticket))
            ->assertSessionHasErrors([
                'confirm_sent' => __('police.actions.validation.confirm_sent_required'),
            ]);

        $this->assertSame('not_sent', $ticket->fresh()->status);
        $this->assertDatabaseCount('police_report_action_histories', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    #[DataProvider('supportedLocales')]
    public function test_ticket_management_labels_render_in_every_supported_locale(string $locale): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);

        $this->withSession(['locale' => $locale])
            ->actingAs($administrator)
            ->get(route('police.admin.tickets.index'))
            ->assertOk()
            ->assertSee(__('police.tickets.title', [], $locale))
            ->assertSee(__('police.tickets.delivery_address', [], $locale))
            ->assertSee(__('police.actions.status.not_sent', [], $locale))
            ->assertDontSee('police.tickets.title');
    }

    public function test_report_action_policy_enforces_role_assignment_and_municipality_scope(): void
    {
        $municipality = $this->municipality('prizren');
        $foreignMunicipality = $this->municipality('pej');
        $citizen = User::factory()->create(['role' => 'citizen']);
        $assignedStaff = $this->user('police_staff', $municipality);
        $unassignedStaff = $this->user('police_staff', $municipality);
        $report = $this->report($citizen, $municipality, [
            'assigned_to_user_id' => $assignedStaff->id,
        ]);
        $localAdministrator = $this->user('police_admin', $municipality);
        $foreignAdministrator = $this->user('police_admin', $foreignMunicipality);
        $communityAdministrator = $this->user('municipal_admin', $municipality);
        $superAdministrator = $this->user('super_admin', $municipality);

        $this->assertTrue(Gate::forUser($localAdministrator)->allows('viewEnforcementActions', $report));
        $this->assertTrue(Gate::forUser($localAdministrator)->allows('manageEnforcementActions', $report));
        $this->assertTrue(Gate::forUser($assignedStaff)->allows('viewEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($assignedStaff)->allows('manageEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($unassignedStaff)->allows('viewEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($foreignAdministrator)->allows('viewEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($foreignAdministrator)->allows('manageEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($communityAdministrator)->allows('viewEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($superAdministrator)->allows('viewEnforcementActions', $report));
        $this->assertFalse(Gate::forUser($citizen)->allows('viewEnforcementActions', $report));
    }

    public function test_assigned_police_staff_can_view_actions_but_cannot_create_or_change_them(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $staff = $this->user('police_staff', $municipality);
        $report = $this->report($citizen, $municipality, [
            'assigned_to_user_id' => $staff->id,
            'subcategory' => 'dangerous_driving',
        ]);
        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('patrol_request'))
            ->assertRedirect();
        $action = PoliceReportAction::query()->sole();

        $this->actingAs($staff)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($action->reference)
            ->assertDontSee(route('police.admin.reports.actions.status', [$report, $action]), false);

        $this->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('warning'))
            ->assertForbidden();
        $this->patch(route('police.admin.reports.actions.status', [$report, $action]), [
            'status' => 'under_review',
        ])->assertForbidden();

        $this->assertDatabaseCount('police_report_actions', 1);
        $this->assertDatabaseCount('police_report_action_histories', 1);
    }

    public function test_community_and_super_admins_cannot_open_police_action_details(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $report = $this->report($citizen, $municipality);
        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('warning'))
            ->assertRedirect();

        $communityAdministrator = $this->user('municipal_admin', $municipality);
        $this->actingAs($communityAdministrator)
            ->get(route('police.reports.show', $report))
            ->assertForbidden();
        $this->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('warning'))
            ->assertForbidden();

        $superAdministrator = $this->user('super_admin', $municipality);
        $this->actingAs($superAdministrator)
            ->get(route('police.reports.show', $report))
            ->assertForbidden();
        $this->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('warning'))
            ->assertForbidden();
    }

    public function test_police_admin_cannot_act_on_a_report_outside_their_municipality(): void
    {
        $municipality = $this->municipality('prizren');
        $foreignMunicipality = $this->municipality('pej');
        $foreignAdministrator = $this->user('police_admin', $foreignMunicipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);

        $this->actingAs($foreignAdministrator)
            ->post(route('police.admin.reports.actions.store', $report), $this->actionPayload('warning'))
            ->assertForbidden();

        $this->assertDatabaseCount('police_report_actions', 0);
    }

    public function test_action_status_route_rejects_an_action_belonging_to_a_different_report(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $firstReport = $this->report($citizen, $municipality);
        $secondReport = $this->report($citizen, $municipality, ['subcategory' => 'dangerous_driving']);
        $this->actingAs($administrator)
            ->post(route('police.admin.reports.actions.store', $secondReport), $this->actionPayload('patrol_request'))
            ->assertRedirect();
        $action = PoliceReportAction::query()->sole();

        $this->patch(route('police.admin.reports.actions.status', [$firstReport, $action]), [
            'status' => 'under_review',
        ])->assertForbidden();

        $this->assertDatabaseHas('police_report_actions', [
            'id' => $action->id,
            'police_report_id' => $secondReport->id,
            'status' => 'requested',
        ]);
        $this->assertDatabaseCount('police_report_action_histories', 1);
    }

    public function test_report_review_is_available_while_action_migration_is_pending(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);
        Schema::shouldReceive('hasTable')->andReturn(false);

        $this->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.title'))
            ->assertSee(__('police.actions.setup_pending'))
            ->assertSee('name="action_type"', false)
            ->assertSee(__('police.actions.issue_ticket'))
            ->assertSee('disabled', false);

        $this->post(
            route('police.admin.reports.actions.store', $report),
            $this->actionPayload('warning'),
        )->assertStatus(503);
    }

    #[DataProvider('supportedLocales')]
    public function test_action_review_labels_are_translated_in_every_supported_locale(string $locale): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('police_admin', $municipality);
        $report = $this->report(User::factory()->create(['role' => 'citizen']), $municipality);

        $this->withSession(['locale' => $locale])
            ->actingAs($administrator)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.actions.title', [], $locale))
            ->assertSee(__('police.actions.types.traffic_ticket', [], $locale))
            ->assertSee(__('police.actions.issue_ticket', [], $locale))
            ->assertDontSee('police.actions.title');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function supportedLocales(): array
    {
        return [
            'Albanian' => ['sq'],
            'Serbian Cyrillic' => ['sr'],
            'English' => ['en'],
            'Bosnian' => ['bs'],
            'Turkish' => ['tr'],
            'Kosovo Romani' => ['rom-x-kos'],
        ];
    }

    private function municipality(string $code): Municipality
    {
        return Municipality::query()->where('code', 'like', $code.'%')->firstOrFail();
    }

    private function user(string $role, Municipality $municipality): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'municipality_id' => $municipality->id,
        ])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function report(User $owner, Municipality $municipality, array $overrides = []): PoliceReport
    {
        return PoliceReport::query()->create(array_replace([
            'reference' => 'PC-'.Str::upper(Str::random(18)),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'user_id' => $owner->id,
            'category' => 'traffic_violations',
            'subcategory' => 'illegal_parking',
            'title' => 'Demonstration traffic concern',
            'description' => 'A fictional traffic report for a feature test.',
            'incident_date' => '2026-03-01',
            'incident_time' => '13:45:00',
            'municipality' => $municipality->name_en,
            'municipality_id' => $municipality->id,
            'location_description' => 'Near the demonstration market crossing',
            'status' => PoliceReport::STATUS_RECEIVED,
            'is_anonymous' => false,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function actionPayload(string $type, array $overrides = []): array
    {
        $defaults = [
            'action_type' => $type,
            'rationale' => 'A fictional demonstration review supports this action.',
            'submission_key' => (string) Str::uuid(),
            'confirm_demo' => '1',
        ];

        if ($type === 'traffic_ticket') {
            $defaults = array_replace($defaults, [
                'delivery_street' => 'Fictional Demo Street',
                'delivery_building_number' => '42',
                'delivery_municipality' => 'Prizren',
                'delivery_additional_details' => 'Unit 3',
                'confirm_delivery_address' => '1',
            ]);
        }

        return array_replace($defaults, $overrides);
    }
}
