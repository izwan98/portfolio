<?php

namespace Tests\Feature\HouseLedger;

use App\Models\HouseLedger\Bill;
use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use App\Models\HouseLedger\Room;
use App\Models\HouseLedger\Tenant;
use App\Models\HouseLedger\User;
use App\Services\HouseLedger\MonthGenerator;
use App\Support\HouseLedger\WhatsApp;
use Database\Seeders\HouseLedgerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2027-01-17 15:00:00');
        $this->seed(HouseLedgerSeeder::class);
    }

    private function signIn(): static
    {
        return $this->actingAs(User::firstOrFail(), 'ledger');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/house-ledger/month')->assertRedirect('/house-ledger/login');
    }

    public function test_an_ordinary_app_user_cannot_open_the_ledger(): void
    {
        $user = \App\Models\User::factory()->create(['email' => 'someone@example.com']);

        $this->post('/house-ledger/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($user, 'web')->get('/house-ledger/month')->assertRedirect('/house-ledger/login');
    }

    public function test_login_works_with_the_seeded_user(): void
    {
        User::firstOrFail()->update(['password' => 'correct-horse']);

        $this->post('/house-ledger/login', ['email' => 'owner@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/house-ledger/login', ['email' => 'owner@example.com', 'password' => 'correct-horse'])->assertRedirect('/house-ledger/month');
        $this->assertAuthenticated('ledger');
    }

    public function test_seeded_january_has_rent_bills_and_loan(): void
    {
        $sum = fn ($kind) => (int) MonthlyEntry::where('month', '2027-01')->where('kind', $kind)->sum('amount');
        $this->assertSame(245000, $sum('rent'));
        $this->assertSame(45000, $sum('bill'));
        $this->assertSame(268411, LoanPayment::firstOrFail()->amount);

        $this->signIn()->get('/house-ledger/month')->assertOk()
            ->assertSee('January 2027')->assertSee('of RM 2,450.00')->assertSee('Tenant E')
            ->assertSee('Middle Room (2 slots)')->assertSee('RM 3,134.11')->assertSee('RM 684.11');
    }

    public function test_before_the_ledger_starts_the_home_page_opens_its_first_month(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $this->signIn()->get('/house-ledger/month')->assertSee('January 2027');
        $this->get('/house-ledger/month/2026-12')->assertSee('No checklist');
    }

    public function test_generating_twice_adds_nothing_and_keeps_edits(): void
    {
        $generator = app(MonthGenerator::class);
        $generator->generate('2027-01');

        $water = MonthlyEntry::where('month', '2027-01')->where('label', 'Water')->firstOrFail();
        $water->update(['amount' => 5230, 'status' => 'paid']);

        $this->assertSame(0, $generator->generate('2027-01'));
        $this->assertSame(5230, $water->fresh()->amount);
        $this->assertSame('paid', $water->fresh()->status);
    }

    public function test_a_new_tenant_is_picked_up_and_fills_the_vacancy_next_month(): void
    {
        $middle = Room::where('name', 'Middle Room')->firstOrFail();
        $middle->update(['rent_per_person' => 28000]);
        Tenant::create(['room_id' => $middle->id, 'name' => 'New person', 'moved_in_on' => '2027-02-10']);

        $generator = app(MonthGenerator::class);
        $generator->generate('2027-01');
        $generator->generate('2027-02');

        $this->assertFalse(MonthlyEntry::where('month', '2027-01')->where('label', 'New person')->exists());
        $this->assertTrue(MonthlyEntry::where('month', '2027-02')->where('label', 'New person')->where('amount', 28000)->exists());
        $this->assertSame(1, MonthlyEntry::where('month', '2027-02')->where('kind', 'vacancy')->value('slots'));
    }

    public function test_ticking_rent_updates_the_summary(): void
    {
        $tenant = MonthlyEntry::where('label', 'Tenant E')->firstOrFail();

        $this->signIn()->patch("/house-ledger/entries/{$tenant->id}", ['paid' => 1, 'amount' => '450.00'])
            ->assertRedirect('/house-ledger/month/2027-01');

        $tenant->refresh();
        $this->assertTrue($tenant->isPaid());
        $this->assertSame('2027-01-17', $tenant->paid_on->format('Y-m-d'));

        $this->get('/house-ledger/month')->assertSee('RM 450.00')->assertSee('1 of 5 paid')->assertSee('Paid 17 Jan');

        $this->patch("/house-ledger/entries/{$tenant->id}", ['paid' => 0]);
        $this->assertFalse($tenant->fresh()->isPaid());
        $this->assertNull($tenant->fresh()->paid_on);
    }

    public function test_amount_and_note_can_be_edited_without_changing_paid(): void
    {
        app(MonthGenerator::class)->generate('2027-01');
        $electricity = MonthlyEntry::where('month', '2027-01')->where('label', 'Electricity')->firstOrFail();

        $this->signIn()->patch("/house-ledger/entries/{$electricity->id}", ['amount' => '118.45', 'note' => 'aircond month']);

        $electricity->refresh();
        $this->assertSame(11845, $electricity->amount);
        $this->assertSame(12000, $electricity->expected_amount);
        $this->assertSame('aircond month', $electricity->note);
        $this->assertFalse($electricity->isPaid());

        $this->patch("/house-ledger/entries/{$electricity->id}", ['amount' => '-5'])->assertSessionHasErrors('amount');
    }

    public function test_a_short_payment_stays_open_until_accepted(): void
    {
        $tenant = MonthlyEntry::where('label', 'Tenant E')->firstOrFail();
        $this->signIn()->patch("/house-ledger/entries/{$tenant->id}", ['paid' => 1, 'amount' => '300']);

        // 3,134.11 out, 2,300 in once the rest pay.
        $this->get('/house-ledger/month')->assertSee('RM 150.00 short')->assertSee('RM 834.11');
        $this->get('/house-ledger/month/2027-02')->assertDontSee('Still open'); // month not created yet

        app(MonthGenerator::class)->generate('2027-02');
        $this->get('/house-ledger/month/2027-02')->assertSee('Still open from earlier months (10)');

        $this->patch("/house-ledger/entries/{$tenant->id}", ['accept_short' => 1]);
        $this->assertSame(0, $tenant->fresh()->outstanding());
        $this->assertSame(8, MonthlyEntry::open()->where('month', '2027-01')->count());
    }

    public function test_whatsapp_link_only_for_unpaid_tenants_with_a_number(): void
    {
        $this->signIn()->get('/house-ledger/month')->assertDontSee('wa.me');
        Tenant::where('name', 'Tenant E')->update(['phone' => '012-345 6789']);
        $this->get('/house-ledger/month')->assertSee('https://wa.me/60123456789?text=Hi%20Tenant%20E', false)->assertSee('RM%20450.00', false);
        $this->assertNull(WhatsApp::number('12345'));

        MonthlyEntry::where('label', 'Tenant E')->update(['status' => 'paid']);
        $this->get('/house-ledger/month')->assertDontSee('wa.me');
    }

    public function test_a_month_that_does_not_exist_offers_the_create_button(): void
    {
        $this->signIn()->get('/house-ledger/month/2027-03')->assertOk()->assertSee('Create month');
        $this->get('/house-ledger/month/2027-13')->assertNotFound();
    }

    public function test_the_scheduled_command_creates_the_current_month(): void
    {
        $this->travelTo('2027-02-01 00:05:00');
        $this->artisan('ledger:generate-month')->assertSuccessful();

        $this->assertSame(5, MonthlyEntry::where('month', '2027-02')->where('kind', 'rent')->count());
        $this->assertSame(4, MonthlyEntry::where('month', '2027-02')->where('kind', 'bill')->count());
        $this->assertSame(4, Bill::count());
    }
}
