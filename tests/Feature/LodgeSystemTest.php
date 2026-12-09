<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CashReceive;
use App\Models\Expense;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Staff;
use Carbon\Carbon;
use Database\Seeders\LodgeDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LodgeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::today('Africa/Nairobi')->setTime(12, 0, 0));
        $this->seed(LodgeDatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/bookings')->assertRedirect('/login');
        $this->get('/payments')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Welcome Back')->assertSee('Sign In');
    }

    public function test_staff_can_login_with_legacy_md5_password_and_upgrades_to_bcrypt(): void
    {
        $response = $this->post('/login', [
            'phonenumber' => '0678429492',
            'password' => '12345',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $staff = Staff::query()->where('phonenumber', '0678429492')->first();
        $this->assertFalse((bool) preg_match('/^[a-f0-9]{32}$/i', $staff->password));

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // Second login works with upgraded bcrypt password
        $this->post('/login', [
            'phonenumber' => '0678429492',
            'password' => '12345',
        ])->assertRedirect('/');
    }

    public function test_inactive_staff_cannot_login(): void
    {
        $response = $this->post('/login', [
            'phonenumber' => '0788900900',
            'password' => '12345',
        ]);

        $response->assertRedirect();
        $this->assertGuest();
    }

    public function test_dashboard_lodge_status_and_cash_submit(): void
    {
        $owner = Staff::query()->findOrFail(2);
        $this->actingAs($owner);

        $this->get('/')->assertOk()->assertSee('Total Rooms')->assertSee('/lodge-status');
        $this->get('/lodge-status')->assertOk()->assertSee('Rooms Available')->assertSee('Booked Rooms');

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();
        $this->post('/lodge-status', [
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertOk()->assertSee('Guest Booked List');

        $this->getJson("/lodge-status?datein={$today}&dateout={$tomorrow}&roomtype_id=11", [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertJsonStructure(['periodLabel', 'isFiltered', 'html']);

        $this->post('/cash-receive', ['cash' => 50000])->assertRedirect('/');
        $this->assertDatabaseHas('cashreceive', [
            'amount' => '50000',
            'staff_ID' => $owner->staffID,
            'status' => 'Not approved',
        ]);
    }

    public function test_lodge_profile_view_and_update(): void
    {
        $owner = Staff::query()->findOrFail(2);
        $this->actingAs($owner);

        $hotel = Hotel::query()->firstOrFail();
        $this->get('/lodge')->assertOk()->assertSee($hotel->name);
        $this->get("/lodge/{$hotel->hotelID}/edit")->assertOk();

        $this->put("/lodge/{$hotel->hotelID}", [
            'hotelRegNo' => 'STATE HOOD LODGE/001',
            'name' => 'State Hood Lodge Updated',
            'address' => 'Kihonda, Morogoro',
            'phone' => '+255621462229',
            'email' => 'skydevelopers100@gmail.com',
            'website' => 'www.statehoodlodge.co.tz',
            'stars' => 5,
            'checkintime' => '11:00',
            'checkouttime' => '10:00',
            'OperationHours' => '24/7',
        ])->assertRedirect('/lodge');

        $this->assertDatabaseHas('hotel', ['name' => 'State Hood Lodge Updated']);
    }

    public function test_full_booking_to_inhouse_and_payment_and_reports_workflow(): void
    {
        $owner = Staff::query()->findOrFail(2);
        $this->actingAs($owner);

        // AJAX endpoints
        $this->post('/ajax/countries', ['nationality' => 'Tanzanian'])
            ->assertOk()->assertSee('Tanzania, United Republic of');
        $this->post('/ajax/countries', ['nationality' => 'Foreigner'])
            ->assertOk()->assertSee('Kenya');
        $this->post('/ajax/room-rates', ['nationality' => 'Tanzanian'])
            ->assertOk()->assertSee('TZS.');
        $this->post('/ajax/default-room', ['roomtype_id' => 11])
            ->assertOk()->assertSee('Default');

        // Guest registration search & form
        $this->get('/guests/register?search=0621462229')->assertOk()->assertSee('William');

        $dateIn = Carbon::now('Africa/Nairobi')->toDateString();
        $dateOut = Carbon::now('Africa/Nairobi')->addDays(2)->toDateString();

        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'John',
            'lname' => 'Tester',
            'gender' => 'Male',
            'adult' => 2,
            'children' => 1,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711223344',
            'dob' => '1992-05-10',
            'tribe' => 'Chagga',
            'occupation' => 'Engineer',
            'travel_from' => 'Dar es Salaam',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $dateIn,
            'dateout' => $dateOut,
        ])->assertRedirect('/bookings');

        $booking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->assertEquals('pending', $booking->bookingstatus);
        $this->assertEquals(2, $booking->bookingdays);
        $this->assertEquals(60000.00, (float) $booking->totalprice);

        // Booking list & printable invoice
        $this->get('/bookings')->assertOk()->assertSee('John Tester');
        $this->get("/bookings/{$booking->bookingID}/invoice")->assertOk()->assertSee('Invoice');

        // Room check & Confirm booking
        $this->get("/bookings/{$booking->bookingID}/confirm")->assertOk()->assertSee('Guest Confirmation');
        $this->post("/bookings/{$booking->bookingID}/confirm", ['newrate' => 11])
            ->assertOk()->assertSee('Confirm Room');

        $room = Room::query()->where('roomtypeID', 11)->where('roomnumber', '!=', 'Default')->firstOrFail();
        $this->post("/bookings/{$booking->bookingID}/complete-confirm", [
            'newrate2' => 11,
            'roomID' => $room->roomID,
            'bookingstatus' => 'confirm',
        ])->assertRedirect('/payments/confirm');

        $payment = Payment::query()->where('bookingID', $booking->bookingID)->firstOrFail();
        $this->assertEquals('Waiting', $payment->paymentstatus);

        // Confirm Payment waiting list
        $this->get('/payments/confirm')->assertOk()->assertSee('John Tester');

        // Advance payment installment 1 (partial)
        $this->get("/payments/{$payment->paymentID}/advance")->assertOk();
        $this->post("/payments/{$payment->paymentID}/advance", [
            'paymentMethod' => 'Cash',
            'adv_amount' => 20000,
            'remarks' => 'First installment',
        ])->assertRedirect('/payments');

        $payment->refresh();
        $this->assertEquals('Advance', $payment->paymentstatus);

        // In-house guests should now include this guest!
        $this->get('/inhouse')->assertOk()->assertSee('John Tester');
        $this->get("/inhouse/{$booking->bookingID}")->assertOk()->assertSee('First installment');

        // Overpayment rejected
        $this->post("/payments/{$payment->paymentID}/advance", [
            'paymentMethod' => 'Mobile Money',
            'adv_amount' => 50000,
            'remarks' => 'Too much',
        ])->assertRedirect();
        $this->assertEquals('Advance', $payment->fresh()->paymentstatus);

        // Final installment completes payment
        $this->post("/payments/{$payment->paymentID}/advance", [
            'paymentMethod' => 'Mobile Money',
            'adv_amount' => 40000,
            'remarks' => 'Final payment',
        ])->assertRedirect('/payments');
        $this->assertEquals('Paid', $payment->fresh()->paymentstatus);

        // Payment records & details
        $this->get('/payments')->assertOk()->assertSee('John Tester');
        $this->get("/payments/{$booking->bookingID}/details")->assertOk()->assertSee('Final payment');

        // PDF & Excel Reports
        $inhousePdf = $this->post('/reports/inhouse/pdf');
        $inhousePdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $inhousePdf->getContent());

        $paymentPdf = $this->post('/reports/payments/pdf');
        $paymentPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $paymentPdf->getContent());

        $inhouseExcel = $this->get('/reports/inhouse/excel');
        $inhouseExcel->assertOk();
        $inhouseExcel->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith("PK\x03\x04", $inhouseExcel->getContent());
    }

    public function test_staff_categories_rooms_and_profile_management(): void
    {
        $owner = Staff::query()->findOrFail(2);
        $this->actingAs($owner);

        // Staff CRUD
        $this->get('/staff')->assertOk()->assertSee('William Tangwa');
        $this->get('/staff/create')->assertOk();
        $this->post('/staff', [
            'firstname' => 'Neema',
            'lastname' => 'Juma',
            'gender' => 'Female',
            'dob' => '1996-03-15',
            'salary' => 220000,
            'phonenumber' => '0755998877',
            'email' => 'neema.juma@example.com',
            'position' => 'Receptionist',
            'status' => 'Active',
            'hiredate' => '2024-01-10',
            'roleID' => 3,
        ])->assertRedirect('/staff');

        $newStaff = Staff::query()->where('phonenumber', '0755998877')->firstOrFail();
        $this->get("/staff/{$newStaff->staffID}/edit")->assertOk();
        $this->put("/staff/{$newStaff->staffID}", [
            'firstname' => 'Neema',
            'lastname' => 'Juma',
            'gender' => 'Female',
            'dob' => '1996-03-15',
            'salary' => 250000,
            'phonenumber' => '0755998877',
            'email' => 'neema.juma@example.com',
            'position' => 'Senior Receptionist',
            'status' => 'Active',
            'hiredate' => '2024-01-10',
            'roleID' => 3,
        ])->assertRedirect('/staff');
        $this->assertDatabaseHas('staff', ['staffID' => $newStaff->staffID, 'position' => 'Senior Receptionist']);
        $this->delete("/staff/{$newStaff->staffID}")->assertRedirect('/staff');
        $this->assertDatabaseMissing('staff', ['staffID' => $newStaff->staffID]);

        // Category CRUD
        $this->get('/categories')->assertOk()->assertSee('Executive');
        $this->get('/categories/create')->assertOk();
        $this->post('/categories', [
            'roomtype_name' => 'Deluxe Suite',
            'capacity' => 2,
            'description' => 'Spacious luxury room',
            'pricepernight' => 50000,
            'pricepernightForeigner' => 25,
        ])->assertRedirect('/categories');

        $cat = RoomType::query()->where('name', 'Deluxe Suite')->firstOrFail();
        $this->assertDatabaseHas('room', ['roomtypeID' => $cat->roomtypeID, 'roomnumber' => 'Default']);

        $this->get("/categories/{$cat->roomtypeID}/edit")->assertOk();
        $this->put("/categories/{$cat->roomtypeID}", [
            'roomtype_name' => 'Deluxe Suite Plus',
            'capacity' => 2,
            'description' => 'Updated luxury room',
            'pricepernight' => 55000,
            'Foreigner' => 28,
        ])->assertRedirect('/categories');

        // Room CRUD
        $this->get('/rooms')->assertOk()->assertSee('11');
        $this->get('/rooms/create')->assertOk();
        $this->post('/rooms', [
            'room_number' => '101',
            'roomtype' => $cat->roomtypeID,
            'roomstatus' => 'Active',
        ])->assertRedirect('/rooms');

        $room = Room::query()->where('roomnumber', '101')->firstOrFail();
        $this->get("/rooms/{$room->roomID}/edit")->assertOk();
        $this->put("/rooms/{$room->roomID}", [
            'room_number' => '102',
            'roomtype' => $cat->roomtypeID,
            'roomstatus' => 'Inactive',
        ])->assertRedirect('/rooms');

        $this->delete("/rooms/{$room->roomID}")->assertRedirect('/rooms');
        $this->assertDatabaseMissing('room', ['roomID' => $room->roomID]);

        // Now category can be deleted
        $this->delete("/categories/{$cat->roomtypeID}")->assertRedirect('/categories');
        $this->assertDatabaseMissing('roomtype', ['roomtypeID' => $cat->roomtypeID]);

        // Profile update & password change
        $this->post('/profile/update', [
            'dob' => '1995-07-02',
            'phonenumber' => '0678429492',
            'email' => 'williamtangwa95@gmail.com',
        ])->assertRedirect();

        $this->post('/profile/password', [
            'currentpassword' => '12345',
            'newpassword' => '54321',
            'confirmpassword' => '54321',
        ])->assertRedirect();
        $this->assertTrue($owner->fresh()->verifyPassword('54321'));
    }

    public function test_reports_center_authorization_periods_and_exports(): void
    {
        // Receptionist (roleID = 3) must NOT see Reports or Management links and is blocked from those routes
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();
        $this->actingAs($receptionist);

        $this->get('/')->assertOk()
            ->assertDontSee('href="'.url('/reports').'"', false)
            ->assertDontSee('href="'.url('/lodge').'"', false)
            ->assertDontSee('href="'.url('/categories').'"', false)
            ->assertDontSee('href="'.url('/rooms').'"', false)
            ->assertDontSee('href="'.url('/staff').'"', false);
        $this->get('/reports')->assertRedirect('/');
        $this->get('/reports/export?type=bookings&period=this_month&format=pdf')->assertRedirect('/');
        $this->get('/lodge')->assertRedirect('/');
        $this->get('/categories')->assertRedirect('/');
        $this->get('/rooms')->assertRedirect('/');
        $this->get('/staff')->assertRedirect('/');

        // Manager (roleID = 2) can access Reports Center
        $manager = Staff::query()->where('roleID', 2)->firstOrFail();
        $this->actingAs($manager);
        $this->get('/')->assertOk()->assertSee('href="'.url('/reports').'"', false);
        $this->get('/reports')->assertOk()->assertSee('Reports Center')->assertSee('Booking Report');

        // Owner / Boss (roleID = 1) can generate all 3 report types across all 6 period modes
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $this->actingAs($owner);

        $periodQueries = [
            'period=day&day_date=2024-05-09',
            'period=weekly&week_date=2024-05-09',
            'period=this_month',
            'period=monthly&month_value=2024-05',
            'period=yearly&year_value=2024',
            'period=custom&start_date=2024-05-01&end_date=2024-05-31',
        ];

        // Seed an expense in May 2024 so expenses report has populated data
        Expense::create([
            'title' => 'TANESCO Electricity Bill',
            'category' => 'Utilities',
            'amount' => 85000,
            'payment_method' => 'Cash',
            'expense_date' => '2024-05-12',
            'reference_no' => 'ELC-2024-05',
            'description' => 'Monthly lodge power units',
            'staffID' => $owner->staffID,
        ]);

        foreach (['bookings', 'payments', 'rooms', 'handovers', 'expenses'] as $type) {
            foreach ($periodQueries as $pq) {
                $this->get("/reports?type={$type}&{$pq}")->assertOk();
            }

            // PDF export
            $pdfResponse = $this->get("/reports/export?type={$type}&period=monthly&month_value=2024-05&format=pdf");
            $pdfResponse->assertOk();
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

            // Excel (.xlsx) export
            $excelResponse = $this->get("/reports/export?type={$type}&period=monthly&month_value=2024-05&format=excel");
            $excelResponse->assertOk();
            $excelResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringStartsWith("PK\x03\x04", $excelResponse->getContent());

            // Print preview
            $printResponse = $this->get("/reports/export?type={$type}&period=custom&start_date=2024-05-01&end_date=2024-05-31&format=print");
            $printResponse->assertOk()->assertSee('Print Now');
        }
    }

    public function test_expenses_crud_and_handover_approval_workflow(): void
    {
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $this->actingAs($owner);

        // Expenses list & create form
        $this->get('/expenses')->assertOk()->assertSee('Expenses Management');
        $this->get('/expenses/create')->assertOk()->assertSee('Register New Expense');

        // Store expense
        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $this->post('/expenses', [
            'title' => 'Cleaning Detergents',
            'category' => 'Cleaning & Supplies',
            'amount' => 35000,
            'payment_method' => 'Cash',
            'expense_date' => $today,
            'reference_no' => 'RCP-001',
            'description' => 'Laundry and room soap',
        ])->assertRedirect('/expenses');

        $expense = Expense::query()->where('title', 'Cleaning Detergents')->firstOrFail();
        $this->get('/expenses')->assertOk()->assertSee('Cleaning Detergents');

        // Visible immediately in Expenses Report
        $this->get('/reports?type=expenses&period=this_month')
            ->assertOk()
            ->assertSee('Cleaning Detergents')
            ->assertSee('35,000');

        // Edit & update expense
        $this->get("/expenses/{$expense->expenseID}/edit")->assertOk()->assertSee('Cleaning Detergents');
        $this->put("/expenses/{$expense->expenseID}", [
            'title' => 'Cleaning Detergents Bulk',
            'category' => 'Cleaning & Supplies',
            'amount' => 42000,
            'payment_method' => 'Mobile Money',
            'expense_date' => $today,
            'reference_no' => 'RCP-001B',
            'description' => 'Updated bulk order',
        ])->assertRedirect('/expenses');
        $this->assertDatabaseHas('expenses', ['expenseID' => $expense->expenseID, 'title' => 'Cleaning Detergents Bulk']);

        // Delete expense
        $this->delete("/expenses/{$expense->expenseID}")->assertRedirect('/expenses');
        $this->assertDatabaseMissing('expenses', ['expenseID' => $expense->expenseID]);

        // Daily handover approval from Reports Center
        $handover = CashReceive::query()->where('status', '!=', 'Approved')->firstOrFail();
        $this->post("/reports/handovers/{$handover->r_id}/approve")->assertRedirect();
        $this->assertEquals('Approved', $handover->fresh()->status);

        // Role-scoped expenses visibility: Owner & Manager see all; Receptionist sees only their own
        $manager = Staff::query()->where('roleID', 2)->firstOrFail();
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();

        $ownerExpense = Expense::create([
            'title' => 'Owner Generator Fuel',
            'category' => 'Transport & Fuel',
            'amount' => 90000,
            'payment_method' => 'Cash',
            'expense_date' => $today,
            'staffID' => $owner->staffID,
        ]);

        $receptionistExpense = Expense::create([
            'title' => 'Reception Stationery Pack',
            'category' => 'Marketing & Admin',
            'amount' => 15000,
            'payment_method' => 'Cash',
            'expense_date' => $today,
            'staffID' => $receptionist->staffID,
        ]);

        // Receptionist sees ONLY their own expense and cannot edit/delete owner's expense
        $this->actingAs($receptionist);
        $this->get('/expenses')->assertOk()
            ->assertSee('Reception Stationery Pack')
            ->assertDontSee('Owner Generator Fuel');
        $this->get("/expenses/{$ownerExpense->expenseID}/edit")->assertRedirect('/expenses');
        $this->delete("/expenses/{$ownerExpense->expenseID}")->assertRedirect('/expenses');
        $this->assertDatabaseHas('expenses', ['expenseID' => $ownerExpense->expenseID]);

        // Manager & Owner see ALL expenses
        $this->actingAs($manager);
        $this->get('/expenses')->assertOk()
            ->assertSee('Reception Stationery Pack')
            ->assertSee('Owner Generator Fuel');

        $this->actingAs($owner);
        $this->get('/expenses')->assertOk()
            ->assertSee('Reception Stationery Pack')
            ->assertSee('Owner Generator Fuel');
    }

    public function test_owner_can_reset_staff_password_with_phone_or_email_confirmation(): void
    {
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $manager = Staff::query()->where('roleID', 2)->firstOrFail();
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();

        // Non-owner (Manager) must NOT see Reset Password button and is blocked from resetting
        $this->actingAs($manager);
        $this->get('/staff')->assertOk()->assertDontSee('reset-password-btn');
        $this->post("/staff/{$receptionist->staffID}/reset-password", [
            'identifier' => $receptionist->phonenumber,
        ])->assertRedirect('/staff');
        $this->assertFalse($receptionist->fresh()->verifyPassword('password'));

        // Owner sees Reset Password button on /staff
        $this->actingAs($owner);
        $this->get('/staff')->assertOk()->assertSee('reset-password-btn');

        // Wrong phone/email confirmation must NOT reset password
        $this->post("/staff/{$receptionist->staffID}/reset-password", [
            'identifier' => '0000000000',
        ])->assertRedirect('/staff');
        $this->assertFalse($receptionist->fresh()->verifyPassword('password'));

        // Valid phone confirmation resets password to "password"
        $this->post("/staff/{$receptionist->staffID}/reset-password", [
            'identifier' => $receptionist->phonenumber,
        ])->assertRedirect('/staff');
        $this->assertTrue($receptionist->fresh()->verifyPassword('password'));

        // Valid email confirmation (case-insensitive) resets password to "password"
        $this->post("/staff/{$manager->staffID}/reset-password", [
            'identifier' => strtoupper((string) $manager->email),
        ])->assertRedirect('/staff');
        $this->assertTrue($manager->fresh()->verifyPassword('password'));
    }

    public function test_daily_handover_role_visibility_and_approval(): void
    {
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $manager = Staff::query()->where('roleID', 2)->firstOrFail();
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();

        $ownerHandover = CashReceive::create([
            'amount' => '111111',
            'staff_ID' => $owner->staffID,
            'received_date' => '2026-12-03 10:00:00',
            'comments' => 'Owner morning shift',
            'status' => 'Not approved',
        ]);

        $receptionistHandover = CashReceive::create([
            'amount' => '222222',
            'staff_ID' => $receptionist->staffID,
            'received_date' => '2026-12-03 18:00:00',
            'comments' => 'Reception evening shift',
            'status' => 'Not approved',
        ]);

        // Receptionist sees Daily Handover link, sees ONLY own submission, can submit new handover, and cannot approve
        $this->actingAs($receptionist);
        $this->get('/')->assertOk()->assertSee('href="'.url('/daily-handover').'"', false);
        $this->post('/daily-handover', [
            'amount' => 75000,
            'comments' => 'Receptionist drawer submission',
        ])->assertRedirect('/daily-handover');
        $this->get('/daily-handover')->assertOk()
            ->assertSee('My Daily Cash Submissions')
            ->assertSee('Receptionist drawer submission')
            ->assertSee('Reception evening shift')
            ->assertDontSee('Owner morning shift');
        $this->post("/daily-handover/{$receptionistHandover->r_id}/approve")->assertRedirect('/daily-handover');
        $this->assertEquals('Not approved', $receptionistHandover->fresh()->status);

        // Manager sees ALL staff handovers and can approve
        $this->actingAs($manager);
        $this->get('/daily-handover')->assertOk()
            ->assertSee('All Staff Daily Handovers')
            ->assertSee('Reception evening shift')
            ->assertSee('Owner morning shift');
        $this->post("/daily-handover/{$receptionistHandover->r_id}/approve")->assertRedirect('/daily-handover');
        $this->assertEquals('Approved', $receptionistHandover->fresh()->status);

        // Owner sees ALL staff handovers and can approve
        $this->actingAs($owner);
        $this->get('/daily-handover')->assertOk()
            ->assertSee('All Staff Daily Handovers')
            ->assertSee('Reception evening shift')
            ->assertSee('Owner morning shift');
        $this->post("/daily-handover/{$ownerHandover->r_id}/approve")->assertRedirect('/daily-handover');
        $this->assertEquals('Approved', $ownerHandover->fresh()->status);
    }

    public function test_super_admin_property_onboarding_and_strict_multitenant_isolation(): void
    {
        $lodge1Owner = Staff::query()->where('roleID', 1)->firstOrFail();

        // Tenant Owner cannot access /super-admin
        $this->actingAs($lodge1Owner);
        $this->get('/super-admin')->assertRedirect('/');

        // Super Admin logs in and is redirected to /super-admin
        $this->post('/logout');
        $this->post('/login', [
            'phonenumber' => '0700000000',
            'password' => 'password',
        ])->assertRedirect('/super-admin');

        $this->get('/')->assertRedirect('/super-admin');
        $this->get('/super-admin')->assertOk()->assertSee('Super Admin Dashboard')->assertSee('State Hood Lodge');
        $this->get('/super-admin/properties/create')->assertOk()->assertSee('Register New Property');

        // Super Admin registers a new Guest House + its Owner
        $this->post('/super-admin/properties', [
            'property_type' => 'Guest House',
            'name' => 'Kilimanjaro Guest House',
            'hotelRegNo' => 'KGH/2026/01',
            'phone' => '+255744556677',
            'email' => 'info@kgh.co.tz',
            'address' => 'Moshi, Kilimanjaro',
            'website' => 'www.kgh.co.tz',
            'stars' => 4,
            'checkintime' => '12:00',
            'checkouttime' => '10:00',
            'OperationHours' => '24/7',
            'owner_firstname' => 'Neema',
            'owner_lastname' => 'Mbowe',
            'owner_gender' => 'Female',
            'owner_phone' => '0744556677',
            'owner_email' => 'neema@kgh.co.tz',
            'owner_password' => 'secret123',
        ])->assertRedirect('/super-admin');

        $newHotel = Hotel::query()->where('name', 'Kilimanjaro Guest House')->firstOrFail();
        $newOwner = Staff::query()->where('phonenumber', '0744556677')->firstOrFail();
        $this->assertEquals(1, (int) $newOwner->roleID);
        $this->assertEquals($newHotel->hotelID, $newOwner->hotelID);

        // New Owner signs in and proceeds with their own property setup
        $this->post('/logout');
        $this->post('/login', [
            'phonenumber' => '0744556677',
            'password' => 'secret123',
        ])->assertRedirect('/');

        // Brand-new business dashboard shows ONLY its 1 Owner, 0 Subscribers, and Tsh. 0 Total Collected
        $this->get('/')->assertOk()
            ->assertSee('1 Active &bull; 0 Subscribers', false)
            ->assertSee('Tsh. 0')
            ->assertDontSee('735,000');

        // Sees only their own property profile, not State Hood Lodge
        $this->get('/lodge')->assertOk()->assertSee('Kilimanjaro Guest House')->assertDontSee('State Hood Lodge');
        $this->get('/lodge/1/edit')->assertRedirect('/lodge');

        // Registers Category, Room, Staff, Guest/Booking, Expense, Handover for Tenant 2
        $this->post('/categories', [
            'roomtype_name' => 'Kilimanjaro Suite',
            'capacity' => 2,
            'description' => 'Mountain view suite',
            'pricepernight' => 80000,
            'pricepernightForeigner' => 45,
        ])->assertRedirect('/categories');

        $kghCategory = RoomType::query()->where('name', 'Kilimanjaro Suite')->firstOrFail();

        $this->post('/rooms', [
            'room_number' => 'K-101',
            'roomtype' => $kghCategory->roomtypeID,
            'roomstatus' => 'Active',
        ])->assertRedirect('/rooms');

        $this->post('/staff', [
            'firstname' => 'Amina',
            'lastname' => 'Kessy',
            'gender' => 'Female',
            'dob' => '1997-04-12',
            'salary' => 200000,
            'phonenumber' => '0744001122',
            'email' => 'amina@kgh.co.tz',
            'position' => 'Receptionist',
            'status' => 'Active',
            'hiredate' => '2026-01-01',
            'roleID' => 3,
        ])->assertRedirect('/staff');

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'David',
            'lname' => 'Mushi',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0744998877',
            'dob' => '1991-01-01',
            'tribe' => 'Chagga',
            'occupation' => 'Business',
            'travel_from' => 'Arusha',
            'travel_to' => 'Moshi',
            'address' => '',
            'roomtype' => $kghCategory->roomtypeID,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        $this->post('/expenses', [
            'title' => 'KGH Solar Maintenance',
            'category' => 'Utilities',
            'amount' => 55000,
            'payment_method' => 'Cash',
            'expense_date' => $today,
        ])->assertRedirect('/expenses');

        $this->post('/daily-handover', [
            'amount' => 80000,
            'comments' => 'KGH Shift Handover',
        ])->assertRedirect('/daily-handover');

        // Tenant 2 Owner sees their own data and ZERO data from State Hood Lodge (Tenant 1)
        $this->get('/categories')->assertOk()->assertSee('Kilimanjaro Suite')->assertDontSee('Special room with better atmosphere');
        $this->get('/rooms')->assertOk()->assertSee('K-101');
        $this->get('/staff')->assertOk()->assertSee('Amina Kessy')->assertDontSee('William Tangwa');
        $this->get('/bookings')->assertOk()->assertSee('David Mushi');
        $this->get('/expenses')->assertOk()->assertSee('KGH Solar Maintenance');
        $this->get('/daily-handover')->assertOk()->assertSee('KGH Shift Handover');
        $this->get('/staff/1/edit')->assertRedirect('/staff');

        // Tenant 1 Owner (State Hood Lodge) sees ZERO data from Tenant 2 (Kilimanjaro Guest House)
        $this->actingAs($lodge1Owner);
        $this->get('/categories')->assertOk()->assertSee('Special room with better atmosphere')->assertDontSee('Kilimanjaro Suite');
        $this->get('/rooms')->assertOk()->assertDontSee('K-101');
        $this->get('/staff')->assertOk()->assertSee('William Tangwa')->assertDontSee('Amina Kessy');
        $this->get('/bookings')->assertOk()->assertDontSee('David Mushi');
        $this->get('/expenses')->assertOk()->assertDontSee('KGH Solar Maintenance');
        $this->get('/daily-handover')->assertOk()->assertDontSee('KGH Shift Handover');

        // Super Admin suspends Kilimanjaro Guest House -> its Owner cannot log in
        $superAdmin = Staff::query()->where('roleID', 5)->firstOrFail();
        $this->actingAs($superAdmin);
        $this->post("/super-admin/properties/{$newHotel->hotelID}/toggle-status")->assertRedirect('/super-admin');
        $this->assertEquals('Suspended', $newHotel->fresh()->status);

        $this->post('/logout');
        $this->post('/login', [
            'phonenumber' => '0744556677',
            'password' => 'secret123',
        ])->assertRedirect();
        $this->assertGuest();
    }

    public function test_inhouse_room_release_makes_room_available_with_audit_trail(): void
    {
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();
        $this->actingAs($receptionist);

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();

        // Create & confirm a paid in-house stay
        $this->post('/guests/store', [
            'title' => 'Mrs.',
            'fname' => 'Sarah',
            'lname' => 'Mushi',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0712990011',
            'dob' => '1993-04-10',
            'tribe' => 'Pare',
            'occupation' => 'Teacher',
            'travel_from' => 'Same',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        $booking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $room = Room::query()->where('roomtypeID', 11)->where('roomnumber', '!=', 'Default')->firstOrFail();

        $this->post("/bookings/{$booking->bookingID}/complete-confirm", [
            'newrate2' => 11,
            'roomID' => $room->roomID,
            'bookingstatus' => 'confirm',
        ])->assertRedirect('/payments/confirm');

        $payment = Payment::query()->where('bookingID', $booking->bookingID)->firstOrFail();
        $this->post("/payments/{$payment->paymentID}/full", [
            'paymentMethod' => 'Cash',
            'paymentStatus' => 'Paid',
        ])->assertRedirect('/payments');

        // Booking is currently in-house
        $this->get('/inhouse')->assertOk()->assertSee('Sarah Mushi')->assertSee('release-room-btn');
        $this->get("/inhouse/{$booking->bookingID}")->assertOk()->assertSee('Release Room');

        // Release requires a reason
        $this->post("/inhouse/{$booking->bookingID}/release", ['release_reason' => ''])
            ->assertSessionHasErrors('release_reason');

        // Over-refund (> total paid) is rejected without releasing
        $this->post("/inhouse/{$booking->bookingID}/release", [
            'release_reason' => 'Too much refund',
            'refund_amount' => 999999,
            'refund_method' => 'Cash',
        ])->assertRedirect();
        $this->assertEquals('confirm', $booking->fresh()->bookingstatus);

        // Release with reason and partial refund records audit trail + refund and frees the room
        $this->post("/inhouse/{$booking->bookingID}/release", [
            'release_reason' => 'Guest checked out early',
            'refund_amount' => 10000,
            'refund_method' => 'Mobile Money',
        ])->assertRedirect('/inhouse');

        $booking->refresh();
        $this->assertEquals('released', $booking->bookingstatus);
        $this->assertEquals('Guest checked out early', $booking->release_reason);
        $this->assertEquals($receptionist->staffID, $booking->released_by);
        $this->assertEquals(10000.00, (float) $booking->refund_amount);
        $this->assertEquals('Mobile Money', $booking->refund_method);
        $this->assertNotNull($booking->released_at);

        // No longer in-house, and room is back in Rooms Available
        $this->get('/inhouse')->assertOk()->assertDontSee('Sarah Mushi');
        $availableIds = app(\App\Services\LodgeQueryService::class)->getAvailableRooms()->pluck('roomID')->all();
        $this->assertContains($room->roomID, $availableIds);

        // Payment record stays visible on /payments and details show release + refund audit info
        $this->get('/payments')->assertOk()->assertSee('Sarah Mushi');
        $this->get("/inhouse/{$booking->bookingID}")->assertOk()
            ->assertSee('Room Released')
            ->assertSee('Guest checked out early')
            ->assertSee($receptionist->full_name)
            ->assertSee('10,000')
            ->assertSee('Mobile Money');

        // Owner sees refund amount in Booking Report
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $this->actingAs($owner);
        $this->get('/reports?type=bookings&period=this_month')
            ->assertOk()
            ->assertSee('Sarah Mushi')
            ->assertSee('10,000');
    }

    public function test_booking_availability_popup_upgrade_and_direct_payment(): void
    {
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();
        $this->actingAs($receptionist);

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();

        // Register a pending booking in Junior (12, 20,000/night)
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'Peter',
            'lname' => 'Mushi',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711334455',
            'dob' => '1990-02-02',
            'tribe' => 'Chagga',
            'occupation' => 'Trader',
            'travel_from' => 'Moshi',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 12,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        $booking = Booking::query()->orderByDesc('bookingID')->firstOrFail();

        // /bookings renders Check Room Availability button
        $this->get('/bookings')->assertOk()->assertSee('Check Room Availability')->assertSee('check-availability-btn');

        // AJAX availability check for current category (12) and upgraded category (11 = Executive, 30,000/night)
        $this->getJson("/bookings/{$booking->bookingID}/availability")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('booking.selectedRoomTypeID', 12);

        $upgradeJson = $this->getJson("/bookings/{$booking->bookingID}/availability?roomtype_id=11")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('booking.selectedRoomTypeID', 11)
            ->assertJsonPath('booking.totalPrice', 30000);

        $execRoomId = $upgradeJson->json('availableRooms.0.roomID');
        $this->assertNotNull($execRoomId);

        // Confirm + Upgrade to Executive + Full Pay directly from popup
        $this->post("/bookings/{$booking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $execRoomId,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Mobile Money',
        ])->assertRedirect('/payments');

        $booking->refresh();
        $this->assertEquals('confirm', $booking->bookingstatus);
        $this->assertEquals($execRoomId, $booking->roomID);
        $this->assertEquals(30000.00, (float) $booking->totalprice);
        $this->assertEquals('Paid', $booking->payment->paymentstatus);
        $this->get('/inhouse')->assertOk()->assertSee('Peter Mushi');

        // Second pending booking: Confirm + Advance Pay directly from popup
        $this->post('/guests/store', [
            'title' => 'Ms.',
            'fname' => 'Anna',
            'lname' => 'Juma',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711556677',
            'dob' => '1994-06-15',
            'tribe' => 'Luguru',
            'occupation' => 'Nurse',
            'travel_from' => 'Dodoma',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 12,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        $booking2 = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $juniorRoomId = $this->getJson("/bookings/{$booking2->bookingID}/availability")
            ->assertOk()
            ->json('availableRooms.0.roomID');

        $this->post("/bookings/{$booking2->bookingID}/confirm-and-pay", [
            'newrate2' => 12,
            'roomID' => $juniorRoomId,
            'action_mode' => 'advance_pay',
            'paymentMethod' => 'Cash',
            'adv_amount' => 10000,
            'remarks' => 'Popup deposit',
        ])->assertRedirect('/payments');

        $booking2->refresh();
        $this->assertEquals('confirm', $booking2->bookingstatus);
        $this->assertEquals('Advance', $booking2->payment->paymentstatus);
        $this->get('/inhouse')->assertOk()->assertSee('Anna Juma');
        // Pre-submit room availability check on Guest Registration (/ajax/check-rooms)
        $this->get('/guests/register')->assertOk()
            ->assertSee('Check Room Availability')
            ->assertSee('Cancel Booking');

        $this->postJson('/ajax/check-rooms', [
            'roomtype_id' => 11,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('categoryName', 'Executive')
            ->assertJsonStructure(['ok', 'categoryName', 'rate', 'availableCount', 'rooms']);

        // Foreigner nationality also uses TZS room rates, and USD/Foreigner rate columns are removed
        $this->post('/ajax/room-rates', ['nationality' => 'Foreigner'])
            ->assertOk()
            ->assertSee('TZS.')
            ->assertDontSee('USD.');
        $this->get('/lodge-status')->assertOk()->assertDontSee('Foreigner (USD)');

        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $this->actingAs($owner);
        $this->get('/categories')->assertOk()->assertDontSee('Foreigner Rate (USD)');
        $this->get('/rooms')->assertOk()->assertDontSee('Foreigner (USD)');
    }

    public function test_coming_inhouse_shows_future_confirmed_and_paid_bookings(): void
    {
        $receptionist = Staff::query()->where('roleID', 3)->firstOrFail();
        $this->actingAs($receptionist);

        $futureIn = Carbon::now('Africa/Nairobi')->addDays(2)->toDateString();
        $futureOut = Carbon::now('Africa/Nairobi')->addDays(4)->toDateString();

        // 1. Future confirmed + paid booking -> MUST appear in /coming-inhouse
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'FuturePaid',
            'lname' => 'Guest',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711889900',
            'dob' => '1991-03-03',
            'tribe' => 'Sukuma',
            'occupation' => 'Doctor',
            'travel_from' => 'Mwanza',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $futureIn,
            'dateout' => $futureOut,
        ])->assertRedirect('/bookings');

        $paidFutureBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $room1 = Room::query()->where('roomtypeID', 11)->where('roomnumber', '!=', 'Default')->firstOrFail();

        $this->post("/bookings/{$paidFutureBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $room1->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // 2. Future confirmed + Waiting (unpaid) booking -> must NOT appear in /coming-inhouse
        $this->post('/guests/store', [
            'title' => 'Ms.',
            'fname' => 'FutureUnpaid',
            'lname' => 'Guest',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711889911',
            'dob' => '1992-04-04',
            'tribe' => 'Haya',
            'occupation' => 'Lawyer',
            'travel_from' => 'Bukoba',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 12,
            'datein' => $futureIn,
            'dateout' => $futureOut,
        ])->assertRedirect('/bookings');

        $unpaidFutureBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $room2 = Room::query()->where('roomtypeID', 12)->where('roomnumber', '!=', 'Default')->firstOrFail();

        $this->post("/bookings/{$unpaidFutureBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 12,
            'roomID' => $room2->roomID,
            'action_mode' => 'confirm_only',
        ])->assertRedirect('/payments/confirm');

        // Verify sidebar link & Coming In-House filtering + Reschedule button
        $this->get('/')->assertOk()->assertSee('href="'.url('/coming-inhouse').'"', false);
        $this->get('/coming-inhouse')->assertOk()
            ->assertSee('Coming In-House Guests')
            ->assertSee('FuturePaid Guest')
            ->assertSee('reschedule-btn')
            ->assertDontSee('FutureUnpaid Guest');
        $this->get('/inhouse')->assertOk()->assertDontSee('FuturePaid Guest');

        // Reschedule availability check returns true for open dates
        $newIn = Carbon::now('Africa/Nairobi')->addDays(5)->toDateString();
        $newOut = Carbon::now('Africa/Nairobi')->addDays(8)->toDateString();
        $this->getJson("/coming-inhouse/{$paidFutureBooking->bookingID}/availability?datein={$newIn}&dateout={$newOut}")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('roomAvailable', true);

        // Reschedule FuturePaid Guest to a 3-night future window (e.g. +5 to +8 days)
        $this->post("/coming-inhouse/{$paidFutureBooking->bookingID}/reschedule", [
            'datein' => $newIn,
            'dateout' => $newOut,
            'reschedule_reason' => 'Guest requested 3-night extension',
        ])->assertRedirect('/coming-inhouse');

        $paidFutureBooking->refresh();
        $this->assertEquals($newIn, $paidFutureBooking->date_in);
        $this->assertEquals($newOut, $paidFutureBooking->date_out);
        $this->assertEquals(3, $paidFutureBooking->bookingdays);
        $this->assertEquals(90000.00, (float) $paidFutureBooking->totalprice);
        $this->assertEquals('Advance', $paidFutureBooking->payment->fresh()->paymentstatus);
        $this->assertEquals('Guest requested 3-night extension', $paidFutureBooking->reschedule_reason);
        $this->assertNotNull($paidFutureBooking->rescheduled_at);
        $this->assertNotNull($paidFutureBooking->rescheduled_by);

        // Create another confirmed & paid booking on the same room for +10 to +12 days
        $busyIn = Carbon::now('Africa/Nairobi')->addDays(10)->toDateString();
        $busyOut = Carbon::now('Africa/Nairobi')->addDays(12)->toDateString();
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'BusyRoom',
            'lname' => 'Holder',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711889922',
            'dob' => '1990-01-01',
            'tribe' => 'Hehe',
            'occupation' => 'Driver',
            'travel_from' => 'Iringa',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $busyIn,
            'dateout' => $busyOut,
        ])->assertRedirect('/bookings');

        $busyBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->post("/bookings/{$busyBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $room1->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // Checking availability on +10 to +12 detects conflict, and rescheduling onto it is blocked
        $this->getJson("/coming-inhouse/{$paidFutureBooking->bookingID}/availability?datein={$busyIn}&dateout={$busyOut}")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('roomAvailable', false);

        $this->post("/coming-inhouse/{$paidFutureBooking->bookingID}/reschedule", [
            'datein' => $busyIn,
            'dateout' => $busyOut,
            'reschedule_reason' => 'Attempted conflicting dates',
        ])->assertRedirect('/coming-inhouse');

        // Original dates remain untouched (not double-assigned!)
        $this->assertEquals($newIn, $paidFutureBooking->fresh()->date_in);

        // Downgrade category (netPaid=60,000 from 2-night initial full_pay, newTotal=20,000 for 1 night => 40,000 refund recorded)
        $downIn = Carbon::now('Africa/Nairobi')->addDays(15)->toDateString();
        $downOut = Carbon::now('Africa/Nairobi')->addDays(16)->toDateString();
        $this->getJson("/coming-inhouse/{$paidFutureBooking->bookingID}/availability?datein={$downIn}&dateout={$downOut}&roomtype_id=12")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('selectedRoomTypeID', 12)
            ->assertJsonPath('difference', -40000);

        $this->post("/coming-inhouse/{$paidFutureBooking->bookingID}/reschedule", [
            'datein' => $downIn,
            'dateout' => $downOut,
            'roomtype_id' => 12,
            'roomID' => $room2->roomID,
            'reschedule_reason' => 'Guest downgraded to Junior Suite',
            'refund_method' => 'Cash',
        ])->assertRedirect('/coming-inhouse');

        $paidFutureBooking->refresh();
        $this->assertEquals($room2->roomID, $paidFutureBooking->roomID);
        $this->assertEquals(20000.00, (float) $paidFutureBooking->totalprice);
        $this->assertEquals(40000.00, (float) $paidFutureBooking->refund_amount);
        $this->assertEquals('Cash', $paidFutureBooking->refund_method);
        $this->assertEquals('Paid', $paidFutureBooking->payment->fresh()->paymentstatus);
        $this->assertEquals('Guest downgraded to Junior Suite', $paidFutureBooking->reschedule_reason);

        // Upgrade category back (20,000 -> 30,000 for 1 night) & collect additional 10,000 now
        $this->post("/coming-inhouse/{$paidFutureBooking->bookingID}/reschedule", [
            'datein' => $downIn,
            'dateout' => $downOut,
            'roomtype_id' => 11,
            'roomID' => $room1->roomID,
            'reschedule_reason' => 'Guest upgraded back to Executive',
            'additional_pay_now' => '1',
            'additional_payment_method' => 'Mobile Money',
        ])->assertRedirect('/coming-inhouse');

        $paidFutureBooking->refresh();
        $this->assertEquals($room1->roomID, $paidFutureBooking->roomID);
        $this->assertEquals(30000.00, (float) $paidFutureBooking->totalprice);
        $this->assertEquals('Paid', $paidFutureBooking->payment->fresh()->paymentstatus);
        $this->assertEquals(70000.00, (float) $paidFutureBooking->payment->advances()->sum('adv_Amount'));

        $this->get("/inhouse/{$paidFutureBooking->bookingID}")
            ->assertOk()
            ->assertSee('Booking Rescheduled')
            ->assertSee('Guest upgraded back to Executive');
    }

    public function test_room_swap_works_on_inhouse_and_coming_inhouse_with_conflict_check_and_reason(): void
    {
        $staff = Staff::query()->firstOrFail();
        $this->actingAs($staff);

        // Ensure at least 3 active rooms in category 11 (Executive)
        $existingRooms = Room::query()
            ->where('roomtypeID', 11)
            ->where('roomnumber', '!=', 'Default')
            ->orderBy('roomID')
            ->get();

        while ($existingRooms->count() < 3) {
            $newRoom = Room::create([
                'roomnumber' => 'E'.(900 + $existingRooms->count()),
                'status' => 'active',
                'hotelID' => $staff->hotelID,
                'roomtypeID' => 11,
            ]);
            $existingRooms->push($newRoom);
        }

        $roomA = $existingRooms[0];
        $roomB = $existingRooms[1];
        $roomC = $existingRooms[2];

        // 1. Current In-House booking on Room A (today -> +2 days)
        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $inhouseOut = Carbon::now('Africa/Nairobi')->addDays(2)->toDateString();

        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'InhouseSwap',
            'lname' => 'Guest',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711334455',
            'dob' => '1990-01-01',
            'tribe' => 'Chagga',
            'occupation' => 'Engineer',
            'travel_from' => 'Arusha',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $today,
            'dateout' => $inhouseOut,
        ])->assertRedirect('/bookings');

        $inhouseBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->post("/bookings/{$inhouseBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $roomA->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // 2. Coming booking occupying Room B (+1 -> +3 days, overlapping InhouseSwap)
        $comingIn = Carbon::now('Africa/Nairobi')->addDay()->toDateString();
        $comingOut = Carbon::now('Africa/Nairobi')->addDays(3)->toDateString();

        $this->post('/guests/store', [
            'title' => 'Ms.',
            'fname' => 'ComingBlocker',
            'lname' => 'Guest',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711334466',
            'dob' => '1991-02-02',
            'tribe' => 'Pare',
            'occupation' => 'Teacher',
            'travel_from' => 'Tanga',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $comingIn,
            'dateout' => $comingOut,
        ])->assertRedirect('/bookings');

        $comingBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->post("/bookings/{$comingBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $roomB->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // Verify Swap button appears on both /inhouse and /coming-inhouse
        $this->get('/inhouse')->assertOk()->assertSee('swap-room-btn');
        $this->get('/coming-inhouse')->assertOk()->assertSee('swap-room-btn');

        // Available swap rooms for inhouseBooking must include Room C, NOT Room B (coming blocker) and NOT Room A (current)
        $swapRes = $this->getJson("/bookings/{$inhouseBooking->bookingID}/swap-rooms")
            ->assertOk()
            ->assertJsonPath('ok', true);
        $availableIds = collect($swapRes->json('availableRooms'))->pluck('roomID')->all();
        $this->assertContains($roomC->roomID, $availableIds);
        $this->assertNotContains($roomB->roomID, $availableIds);
        $this->assertNotContains($roomA->roomID, $availableIds);

        // Attempting to swap into occupied Room B is blocked
        $this->post("/bookings/{$inhouseBooking->bookingID}/swap", [
            'new_room_id' => $roomB->roomID,
            'swap_reason' => 'Attempt swap to occupied room',
            'redirect_to' => 'inhouse',
        ])->assertRedirect('/inhouse');
        $this->assertEquals($roomA->roomID, $inhouseBooking->fresh()->roomID);

        // Swapping into free Room C succeeds with reason & audit fields
        $this->post("/bookings/{$inhouseBooking->bookingID}/swap", [
            'new_room_id' => $roomC->roomID,
            'swap_reason' => 'Guest prefers quieter room #' . $roomC->roomnumber,
            'redirect_to' => 'inhouse',
        ])->assertRedirect('/inhouse');

        $inhouseBooking->refresh();
        $this->assertEquals($roomC->roomID, $inhouseBooking->roomID);
        $this->assertEquals($roomA->roomID, $inhouseBooking->swapped_from_room_id);
        $this->assertEquals('Guest prefers quieter room #' . $roomC->roomnumber, $inhouseBooking->swap_reason);
        $this->assertNotNull($inhouseBooking->swapped_at);
        $this->assertEquals($staff->staffID, $inhouseBooking->swapped_by);

        $this->get("/inhouse/{$inhouseBooking->bookingID}")
            ->assertOk()
            ->assertSee('Room Swapped')
            ->assertSee('Guest prefers quieter room #' . $roomC->roomnumber);
    }

    public function test_today_booking_before_checkin_time_appears_in_coming_inhouse_not_inhouse(): void
    {
        $staff = Staff::query()->firstOrFail();
        $this->actingAs($staff);

        // Configure hotel checkintime & checkouttime to 10:00 and set current time to 09:53 AM
        $hotel = Hotel::query()->firstOrFail();
        $hotel->update([
            'checkintime' => '10:00',
            'checkouttime' => '10:00',
        ]);

        Carbon::setTestNow(Carbon::today('Africa/Nairobi')->setTime(9, 53, 0));

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $yesterday = Carbon::now('Africa/Nairobi')->subDay()->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();

        $room = Room::query()->where('roomtypeID', 11)->where('roomnumber', '!=', 'Default')->firstOrFail();

        // Previous-night guest checking out today at 10:00
        $this->post('/guests/store', [
            'title' => 'Miss.',
            'fname' => 'CheckoutSoon',
            'lname' => 'Guest',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711000111',
            'dob' => '1992-01-01',
            'tribe' => 'Haya',
            'occupation' => 'Nurse',
            'travel_from' => 'Mwanza',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $yesterday,
            'dateout' => $today,
        ])->assertRedirect('/bookings');

        $prevBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->post("/bookings/{$prevBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $room->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // At 10:40 AM (after 10:00 checkout), $room must be available for today -> tomorrow
        // on both /lodge-status and /ajax/check-rooms (checkout at 10:00 does NOT block check-in at 10:00).
        Carbon::setTestNow(Carbon::today('Africa/Nairobi')->setTime(10, 40, 0));

        $this->get("/lodge-status?datein={$today}&dateout={$tomorrow}&roomtype_id=11")
            ->assertOk()
            ->assertDontSee('CheckoutSoon Guest');

        $checkRes = $this->postJson('/ajax/check-rooms', [
            'roomtype_id' => 11,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertOk()->assertJsonPath('ok', true);

        $availableIds = collect($checkRes->json('rooms'))->pluck('roomID')->all();
        $this->assertContains($room->roomID, $availableIds);

        // Reset clock back to 09:53 AM to verify pre-10:00 Coming In-House behavior
        Carbon::setTestNow(Carbon::today('Africa/Nairobi')->setTime(9, 53, 0));

        // Today's incoming guest checking in today at 10:00
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'ArrivingTenAM',
            'lname' => 'Guest',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0711000222',
            'dob' => '1990-01-01',
            'tribe' => 'Sukuma',
            'occupation' => 'Trader',
            'travel_from' => 'Dodoma',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        $todayBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $this->post("/bookings/{$todayBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $room->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // At 09:53 AM: CheckoutSoon is still In-House; ArrivingTenAM is in Coming In-House (NOT In-House)
        $this->get('/inhouse')->assertOk()
            ->assertSee('CheckoutSoon Guest')
            ->assertDontSee('ArrivingTenAM Guest');

        $this->get('/coming-inhouse')->assertOk()
            ->assertSee('ArrivingTenAM Guest')
            ->assertSee('Today');

        // At 10:00 AM: CheckoutSoon checks out, and ArrivingTenAM becomes In-House
        Carbon::setTestNow(Carbon::today('Africa/Nairobi')->setTime(10, 0, 0));

        $this->get('/inhouse')->assertOk()
            ->assertSee('ArrivingTenAM Guest')
            ->assertDontSee('CheckoutSoon Guest');

        $this->get('/coming-inhouse')->assertOk()
            ->assertDontSee('ArrivingTenAM Guest');
    }

    public function test_live_returning_guest_lookup_searches_by_name_phone_email_and_returns_multiple(): void
    {
        $staff = Staff::query()->firstOrFail();
        $this->actingAs($staff);

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();

        // Create two guests sharing first name "ZanzibarLookup" with different last names & phones
        foreach ([
            ['fname' => 'ZanzibarLookup', 'lname' => 'Alpha', 'phone' => '0659790955', 'email' => 'z.alpha@example.com'],
            ['fname' => 'ZanzibarLookup', 'lname' => 'Beta', 'phone' => '0754112233', 'email' => 'z.beta@example.com'],
        ] as $row) {
            $this->post('/guests/store', [
                'title' => 'Mr.',
                'fname' => $row['fname'],
                'lname' => $row['lname'],
                'gender' => 'Male',
                'adult' => 1,
                'children' => 0,
                'nation' => 'Tanzanian',
                'country' => 'Tanzania, United Republic of',
                'email' => $row['email'],
                'phone' => $row['phone'],
                'dob' => '1990-01-01',
                'tribe' => 'Sukuma',
                'occupation' => 'Trader',
                'travel_from' => 'Mwanza',
                'travel_to' => 'Morogoro',
                'address' => 'Kihonda',
                'roomtype' => 11,
                'datein' => $today,
                'dateout' => $tomorrow,
            ])->assertRedirect('/bookings');
        }

        // Live search by first name returns both candidates so user can select the right one
        $multiRes = $this->getJson('/guests/search?q=ZanzibarLookup')
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertCount(2, $multiRes->json('guests'));

        // Live search by full name ("ZanzibarLookup Beta") narrows to 1 exact match with profile fields
        $exactRes = $this->getJson('/guests/search?q=ZanzibarLookup+Beta')
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertCount(1, $exactRes->json('guests'));
        $this->assertEquals('0754112233', $exactRes->json('guests.0.phone'));
        $this->assertEquals('Kihonda', $exactRes->json('guests.0.address'));

        // Search by phone still works
        $this->getJson('/guests/search?q=0659790955')
            ->assertOk()
            ->assertJsonCount(1, 'guests')
            ->assertJsonPath('guests.0.lname', 'Alpha');
    }

    public function test_booking_report_filters_by_booking_status_and_payment_status(): void
    {
        $owner = Staff::query()->where('roleID', 1)->firstOrFail();
        $this->actingAs($owner);

        $today = Carbon::now('Africa/Nairobi')->toDateString();
        $tomorrow = Carbon::now('Africa/Nairobi')->addDay()->toDateString();

        // 1. Confirmed + Paid booking
        $this->post('/guests/store', [
            'title' => 'Mr.',
            'fname' => 'ReportPaid',
            'lname' => 'Guest',
            'gender' => 'Male',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0712000111',
            'dob' => '1990-01-01',
            'tribe' => 'Chagga',
            'occupation' => 'Engineer',
            'travel_from' => 'Arusha',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 11,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');
        $paidBooking = Booking::query()->orderByDesc('bookingID')->firstOrFail();
        $room = Room::query()->where('roomtypeID', 11)->where('roomnumber', '!=', 'Default')->firstOrFail();
        $this->post("/bookings/{$paidBooking->bookingID}/confirm-and-pay", [
            'newrate2' => 11,
            'roomID' => $room->roomID,
            'action_mode' => 'full_pay',
            'paymentMethod' => 'Cash',
        ])->assertRedirect('/payments');

        // 2. Pending + Unpaid booking
        $this->post('/guests/store', [
            'title' => 'Ms.',
            'fname' => 'ReportPending',
            'lname' => 'Guest',
            'gender' => 'Female',
            'adult' => 1,
            'children' => 0,
            'nation' => 'Tanzanian',
            'country' => 'Tanzania, United Republic of',
            'email' => '',
            'phone' => '0712000222',
            'dob' => '1991-02-02',
            'tribe' => 'Haya',
            'occupation' => 'Teacher',
            'travel_from' => 'Mwanza',
            'travel_to' => 'Morogoro',
            'address' => '',
            'roomtype' => 12,
            'datein' => $today,
            'dateout' => $tomorrow,
        ])->assertRedirect('/bookings');

        // Filter by booking_status=pending & payment_status=unpaid -> sees ReportPending, not ReportPaid
        $this->get('/reports?type=bookings&period=this_month&booking_status=pending&payment_status=unpaid')
            ->assertOk()
            ->assertSee('ReportPending Guest')
            ->assertDontSee('ReportPaid Guest');

        // Filter by booking_status=confirm & payment_status=paid -> sees ReportPaid, not ReportPending
        $this->get('/reports?type=bookings&period=this_month&booking_status=confirm&payment_status=paid')
            ->assertOk()
            ->assertSee('ReportPaid Guest')
            ->assertDontSee('ReportPending Guest');

        // Print export also respects filters & includes Booking Cash Summary
        $this->get('/reports/export?type=bookings&period=this_month&booking_status=confirm&payment_status=paid&format=print')
            ->assertOk()
            ->assertSee('ReportPaid Guest')
            ->assertDontSee('ReportPending Guest')
            ->assertSee('BOOKING CASH SUMMARY')
            ->assertSee('Net Cash Amount Paid (Paid - Refund)');

        // PDF export succeeds with Booking Cash Summary
        $this->get('/reports/export?type=bookings&period=this_month&format=pdf')
            ->assertOk();

        // Excel export includes Paid, Refund, Cancelled, and Net Cash summary at the bottom
        $excelResponse = $this->get('/reports/export?type=bookings&period=this_month&format=excel')
            ->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'booking_report_').'.xlsx';
        ob_start();
        $excelResponse->sendContent();
        $binary = ob_get_clean();
        file_put_contents($tmpXlsx, $binary);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpXlsx);
        $sheetText = collect($spreadsheet->getActiveSheet()->toArray())->flatten()->filter()->implode(' | ');
        @unlink($tmpXlsx);

        $this->assertStringContainsString('BOOKING CASH SUMMARY', $sheetText);
        $this->assertStringContainsString('Sum of Paid', $sheetText);
        $this->assertStringContainsString('Sum of Refund', $sheetText);
        $this->assertStringContainsString('Sum of Cancelled', $sheetText);
        $this->assertStringContainsString('Net Cash Amount Paid (Paid - Refund)', $sheetText);
    }
}
