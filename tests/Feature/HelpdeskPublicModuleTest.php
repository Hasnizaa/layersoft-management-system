<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpdeskPublicModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TicketCategory::firstOrCreate(
            ['id' => 1],
            ['name_en' => 'Technical', 'name_ms' => 'Teknikal', 'is_active' => true, 'sort_order' => 1]
        );
    }

    public function test_public_ticket_creation_without_locale_uses_current_app_locale(): void
    {
        app()->setLocale('en');

        $response = $this->post(route('helpdesk.public.store'), [
            'requester_name' => 'Ali',
            'requester_email' => 'ali@example.com',
            'category_id' => 1,
            'subject' => 'Test Subject',
            'description' => 'Test Description',
            'form_started_at' => time() - 10,
            'website' => '',
        ]);

        $response->assertRedirect(route('helpdesk.public.thanks'));
        $ticket = Ticket::query()->where('requester_email', 'ali@example.com')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('en', $ticket->locale);
    }

    public function test_public_ticket_creation_handles_empty_optional_fields_and_invalid_locale(): void
    {
        app()->setLocale('ms');

        $response = $this->post(route('helpdesk.public.store'), [
            'requester_name' => 'Siti',
            'requester_email' => 'siti@example.com',
            'requester_company' => '',
            'requester_phone' => '',
            'category_id' => 1,
            'subject' => 'Syarikat Kosong',
            'description' => 'Tiada syarikat atau telefon',
            'locale' => 'invalid-locale',
            'form_started_at' => time() - 10,
            'website' => '',
        ]);

        $response->assertRedirect(route('helpdesk.public.thanks'));
        $ticket = Ticket::query()->where('requester_email', 'siti@example.com')->first();
        $this->assertNotNull($ticket);
        $this->assertNull($ticket->requester_company);
        $this->assertNull($ticket->requester_phone);
        $this->assertEquals('ms', $ticket->locale);
    }
}
