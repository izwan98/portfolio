<?php

namespace Tests\Feature\HouseLedger;

use App\Models\HouseLedger\Bill;
use App\Models\HouseLedger\Loan;
use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use App\Models\HouseLedger\Room;
use App\Models\HouseLedger\Tenant;
use App\Models\HouseLedger\User;
use App\Services\HouseLedger\MonthGenerator;
use Database\Seeders\HouseLedgerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2027-01-17 15:00:00');
        $this->seed(HouseLedgerSeeder::class);
        $this->actingAs(User::firstOrFail(), 'ledger');
    }

    private function line(string $label, string $month = '2027-01'): ?MonthlyEntry
    {
        return MonthlyEntry::where('month', $month)->where('kind', '!=', 'vacancy')->where('label', $label)->first();
    }

    private function tenant(array $with = []): array
    {
        return $with + ['name' => 'Farid', 'room_id' => Room::where('name', 'Middle Room')->value('id'), 'security_deposit' => '280', 'utility_deposit' => '150'];
    }

    public function test_pages_need_login(): void
    {
        auth('ledger')->logout();
        $this->get('/house-ledger/settings')->assertRedirect('/house-ledger/login');
        $this->get('/house-ledger/review')->assertRedirect('/house-ledger/login');
        $this->get('/house-ledger/review/2027/export')->assertRedirect('/house-ledger/login');
    }

    public function test_renaming_a_tenant_updates_every_month_even_when_paid(): void
    {
        $this->line('Tenant A')->update(['status' => 'paid']);
        $a = Tenant::where('name', 'Tenant A')->firstOrFail();

        // No move-in date on record, but a contract end: must be allowed.
        $this->put("/house-ledger/settings/tenants/{$a->id}", $this->tenant(['name' => 'Hafiz', 'room_id' => $a->room_id, 'contract_ends_on' => '2027-06-30']))
            ->assertSessionHasNoErrors()->assertRedirect('/house-ledger/settings');
        $this->assertTrue($this->line('Hafiz')->isPaid());
        $this->get('/house-ledger/settings')->assertOk()->assertSee('Hafiz')->assertSee('Deposits held RM 430.00');
    }

    public function test_new_tenant_fills_the_empty_slot_this_month(): void
    {
        $middle = Room::where('name', 'Middle Room')->firstOrFail();
        $this->put("/house-ledger/settings/rooms/{$middle->id}", ['name' => 'Middle Room', 'capacity' => 2, 'rent_per_person' => '280']);
        $this->post('/house-ledger/settings/tenants', $this->tenant(['moved_in_on' => '2027-01-15']))->assertSessionHasNoErrors();

        $this->assertSame(28000, $this->line('Farid')->amount);
        $this->assertSame(1, MonthlyEntry::where('kind', 'vacancy')->value('slots'));
        $this->assertSame('2027-07-14', Tenant::where('name', 'Farid')->first()->contract_ends_on->format('Y-m-d'));

        $this->post('/house-ledger/settings/tenants', $this->tenant(['name' => 'Two', 'moved_in_on' => '2027-01-15']))->assertSessionHasNoErrors();
        $this->assertSame(0, MonthlyEntry::where('kind', 'vacancy')->count());
        $this->post('/house-ledger/settings/tenants', $this->tenant(['name' => 'Three', 'moved_in_on' => '2027-01-15']))->assertSessionHasErrors('room_id');
    }

    public function test_rent_change_skips_lines_already_ticked_or_edited_and_past_months(): void
    {
        $this->travelTo('2027-02-10');
        app(MonthGenerator::class)->generate('2027-02');
        $this->line('Tenant A', '2027-02')->update(['status' => 'paid']);
        $master = Room::where('name', 'Master Bedroom')->firstOrFail();
        $this->put("/house-ledger/settings/rooms/{$master->id}", ['name' => 'Master Bedroom', 'capacity' => 2, 'rent_per_person' => '550']);

        $this->assertSame(50000, $this->line('Tenant A', '2027-02')->amount);
        $this->assertSame(55000, $this->line('Tenant B', '2027-02')->amount);
        $this->assertSame(50000, $this->line('Tenant B', '2027-01')->amount);
    }

    public function test_moving_out_removes_later_rent_and_shows_the_deposit_to_return(): void
    {
        app(MonthGenerator::class)->generate('2027-02');
        $tenant = Tenant::where('name', 'Tenant E')->firstOrFail();
        $data = $this->tenant(['name' => 'Tenant E', 'room_id' => $tenant->room_id, 'security_deposit' => '450', 'moved_out_on' => '2027-01-31']);
        $this->put("/house-ledger/settings/tenants/{$tenant->id}", $data)->assertSessionHasNoErrors();

        $this->assertNotNull($this->line('Tenant E', '2027-01'));
        $this->assertNull($this->line('Tenant E', '2027-02'));

        $this->travelTo('2027-02-05');
        $this->get('/house-ledger/settings')->assertSee('Return RM 600.00');
        $this->put("/house-ledger/settings/tenants/{$tenant->id}", $data + ['deposits_returned_on' => '2027-02-05']);
        $this->get('/house-ledger/settings')->assertSee('Deposits held RM 0.00');
    }

    public function test_tenant_with_paid_rent_cannot_be_deleted(): void
    {
        $tenant = Tenant::where('name', 'Tenant E')->firstOrFail();
        $this->line('Tenant E')->update(['status' => 'paid']);
        $this->delete("/house-ledger/settings/tenants/{$tenant->id}")->assertSessionHasErrors('tenant');

        $b = Tenant::where('name', 'Tenant B')->firstOrFail();
        $this->delete("/house-ledger/settings/tenants/{$b->id}")->assertSessionHasNoErrors();
        $this->assertNull($this->line('Tenant B'));
    }

    public function test_bills_and_loan(): void
    {
        $water = Bill::where('name', 'Water')->firstOrFail();
        $this->put("/house-ledger/settings/bills/{$water->id}", ['name' => 'Water', 'estimated_amount' => '55']); // unticked = paused
        $this->assertNull($this->line('Water'));
        $this->post('/house-ledger/settings/bills', ['name' => 'Cleaner', 'estimated_amount' => '80', 'starts_month' => '2027-01', 'is_active' => 1]);
        $this->assertSame(8000, $this->line('Cleaner')->amount);

        $loan = ['principal' => '500000', 'annual_rate' => '5', 'term_months' => 360];
        $this->put('/house-ledger/settings/loan', $loan + ['starts_month' => '2027-03']);
        $this->assertSame(0, LoanPayment::count());
        $this->assertSame(268411, Loan::first()->monthly_payment);
        $this->put('/house-ledger/settings/loan', $loan + ['starts_month' => '2027-01', 'monthly_payment' => '1700']);
        $this->assertSame(170000, LoanPayment::firstOrFail()->amount);
    }

    public function test_contract_notice_on_the_month_page(): void
    {
        Tenant::where('name', 'Tenant E')->update(['contract_ends_on' => '2027-02-20']);
        $this->get('/house-ledger/month')->assertSee('contract ends 20 Feb 2027');
    }

    public function test_review_counts_only_money_that_moved(): void
    {
        $this->line('Tenant E')->update(['status' => 'paid', 'amount' => 42000]);
        $this->line('Water')->update(['status' => 'paid', 'amount' => 4550, 'note' => '=1+1']);
        LoanPayment::firstOrFail()->update(['status' => 'paid']);

        // 420.00 - 45.50 - 2,684.11 = -2,309.61
        $this->get('/house-ledger/review')->assertOk()->assertSee('2027 review')->assertSee('I topped up')->assertSee('RM 2,309.61')
            ->assertSee('Average RM 45.50')->assertSee('1 of 360 payments');

        $csv = $this->get('/house-ledger/review/2027/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('2027-01,rent,"Tenant E","Study Room",450.00,420.00,paid', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertCount(11, explode("\n", trim($csv))); // header, 5 rent, 4 bills, loan
    }
}
