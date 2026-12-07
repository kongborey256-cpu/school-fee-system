<?php

namespace Tests\Feature\Setup;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LegacyDataPreservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_setup_does_not_change_legacy_billing_records(): void
    {
        $this->seed(DemoDataSeeder::class);

        $legacyCounts = [
            'terms' => DB::table('terms')->count(),
            'fees' => DB::table('fees')->count(),
            'student_fees' => DB::table('student_fees')->count(),
            'payments' => DB::table('payments')->count(),
            'receipts' => DB::table('receipts')->count(),
        ];

        Sanctum::actingAs(User::factory()->admin()->create());

        $year = AcademicYear::query()->create([
            'name' => '2027-2028 Academic Year',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-06-30',
            'is_current' => false,
        ]);
        $class = SchoolClass::query()->create(['name' => 'Grade 12-C', 'is_active' => true]);
        $feeType = FeeType::query()->create(['name' => 'Technology Fee', 'code' => 'TECH', 'is_active' => true]);

        $this->postJson('/api/setup/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount' => '250.00',
        ])->assertCreated();

        $this->assertSame($legacyCounts['terms'], DB::table('terms')->count());
        $this->assertSame($legacyCounts['fees'], DB::table('fees')->count());
        $this->assertSame($legacyCounts['student_fees'], DB::table('student_fees')->count());
        $this->assertSame($legacyCounts['payments'], DB::table('payments')->count());
        $this->assertSame($legacyCounts['receipts'], DB::table('receipts')->count());
    }
}
