<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpdeskPortalRedesignTest extends TestCase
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

    public function test_public_helpdesk_pages_do_not_contain_internal_staff_branding(): void
    {
        $ticket = Ticket::create([
            'number' => 'LYSM.TKT.26.001',
            'token' => \Illuminate\Support\Str::random(48),
            'subject' => 'Test Subject',
            'description' => 'Test Description',
            'category_id' => 1,
            'priority' => Ticket::PRIORITY_NORMAL,
            'status' => Ticket::STATUS_OPEN,
            'requester_name' => 'Ali',
            'requester_email' => 'ali@example.com',
            'locale' => 'ms',
            'last_activity_at' => now(),
            'source' => 'web',
        ]);

        $urls = [
            route('helpdesk.public.create'),
            route('helpdesk.public.thanks'),
            route('helpdesk.track.form'),
            route('helpdesk.track.show', $ticket->token),
        ];

        foreach ($urls as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $content = $response->getContent();

            $this->assertStringNotContainsString('Internal Staff Portal', $content);
            $this->assertStringNotContainsString('Layersoft Management System', $content);
            $this->assertStringNotContainsString('One platform to manage your leave, claims, projects, and documents', $content);
        }
    }
}
