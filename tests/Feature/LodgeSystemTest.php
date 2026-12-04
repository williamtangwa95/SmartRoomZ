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
        $this->seed(LodgeDatabaseSeeder::class);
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

        $this->getJson("/lodge-status?datein={$today}&dateout={$tomorrow}", [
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
}
