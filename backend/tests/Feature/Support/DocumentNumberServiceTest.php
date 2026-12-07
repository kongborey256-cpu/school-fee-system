<?php

namespace Tests\Feature\Support;

use App\Support\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_increment_per_document_type_and_period(): void
    {
        $service = app(DocumentNumberService::class);

        $this->assertSame('INV-2026-000001', $service->next('invoice', '2026', 'INV'));
        $this->assertSame('INV-2026-000002', $service->next('invoice', '2026', 'INV'));
        $this->assertSame('INV-2027-000001', $service->next('invoice', '2027', 'INV'));
        $this->assertSame('RCPT-2026-000001', $service->next('receipt', '2026', 'RCPT'));
    }
}
