<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\FeeItem;
use App\Models\Program;
use App\Models\ReceiptBooklet;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounting_can_bill_and_record_partial_then_full_payment(): void
    {
        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $booklet = ReceiptBooklet::query()->create(['booklet_code' => 'TEST-001', 'cashier_id' => $accountant->id, 'prefix' => 'ACX-'.today()->format('Y').'-', 'start_number' => 1, 'end_number' => 10, 'next_number' => 1, 'number_padding' => 6, 'status' => 'active']);
        $studentUser = User::factory()->create();
        $student = Student::query()->create(['user_id' => $studentUser->id, 'program_id' => Program::query()->create(['code' => 'BSIT', 'name' => 'Information Technology'])->id, 'student_number' => '2026-0001', 'year_level' => 1, 'status' => 'active']);
        $this->actingAs($accountant);

        $this->get('/accounting/ledger')->assertOk()->assertInertia(fn (Assert $page) => $page->component('accounting/ledger')->where('summary.outstanding', '0'));
        $this->post('/accounting/fees', ['code' => 'TUITION-1', 'name' => 'First term tuition', 'amount' => '1000.00', 'due_on' => now()->addWeek()->toDateString()])->assertRedirect();
        $feeId = (int) FeeItem::query()->value('id');
        $this->post('/accounting/charges', ['student_id' => $student->id, 'fee_item_id' => $feeId])->assertRedirect();
        $chargeId = (int) StudentCharge::query()->value('id');
        $this->post('/accounting/charges/'.$chargeId.'/payments', ['amount' => '250.00', 'method' => 'cash', 'reference' => 'OR-001', 'receipt_booklet_id' => $booklet->id, 'received_on' => today()->toDateString()])->assertRedirect();
        $this->post('/accounting/charges/'.$chargeId.'/payments', ['amount' => '800.00', 'method' => 'cash', 'reference' => 'OR-002', 'receipt_booklet_id' => $booklet->id, 'received_on' => today()->toDateString()])->assertSessionHasErrors('amount');
        $this->post('/accounting/charges/'.$chargeId.'/payments', ['amount' => '750.00', 'method' => 'gcash', 'reference' => 'OR-003', 'receipt_booklet_id' => $booklet->id, 'received_on' => today()->toDateString()])->assertRedirect();

        $this->assertDatabaseCount('student_payments', 2);
        $payment = StudentPayment::query()->firstOrFail();
        $this->assertSame('ACX-'.today()->format('Y').'-000001', $payment->official_receipt_no);
        $this->assertSame(3, $booklet->fresh()->next_number);
        $this->get('/accounting/ledger')->assertInertia(fn (Assert $page) => $page
            ->where('summary.outstanding', '0')
            ->where('charges.0.status', 'paid')
            ->where('charges.0.paid', '1000.00')
        );
        $this->actingAs($studentUser)->get('/student/finance')->assertInertia(fn (Assert $page) => $page->component('student/finance')->has('charges', 1)->has('payments', 2)->where('payments.0.receiptNo', fn ($number) => str_starts_with($number, 'ACX-')));
        $this->actingAs($accountant)->get('/accounting/receipts/'.$payment->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('accounting/receipt')->where('receipt.number', $payment->official_receipt_no));
        $this->actingAs($studentUser)->get('/accounting/receipts/'.$payment->id)->assertOk();
        $otherStudent = User::factory()->create();
        $this->actingAs($otherStudent)->get('/accounting/receipts/'.$payment->id)->assertForbidden();
    }

    public function test_bulk_billing_targets_only_enrolled_students_and_skips_duplicates(): void
    {
        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $program = Program::query()->create(['code' => 'BSCS', 'name' => 'Computer Science', 'status' => 'active']);
        $otherProgram = Program::query()->create(['code' => 'BSBA', 'name' => 'Business Administration', 'status' => 'active']);
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $term = AcademicTerm::query()->create(['academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20', 'status' => 'active']);
        $course = Course::query()->create(['code' => 'CS101', 'title' => 'Introduction to Computer Science', 'units' => 3, 'status' => 'active']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'section' => 'CS-1A']);
        $eligible = collect([1, 2])->map(function (int $number) use ($program): Student {
            $user = User::factory()->create();

            return Student::query()->create(['user_id' => $user->id, 'program_id' => $program->id, 'student_number' => 'CS-000'.$number, 'year_level' => 1, 'status' => 'active']);
        });
        $notEnrolledUser = User::factory()->create();
        Student::query()->create(['user_id' => $notEnrolledUser->id, 'program_id' => $program->id, 'student_number' => 'CS-0003', 'year_level' => 1, 'status' => 'active']);
        $otherProgramUser = User::factory()->create();
        Student::query()->create(['user_id' => $otherProgramUser->id, 'program_id' => $otherProgram->id, 'student_number' => 'BA-0001', 'year_level' => 1, 'status' => 'active']);
        foreach ($eligible as $student) {
            Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
        }
        $fee = FeeItem::query()->create(['code' => 'LAB-1', 'name' => 'Laboratory fee', 'amount' => '500.00', 'academic_term_id' => $term->id, 'is_active' => true, 'created_by' => $accountant->id]);

        $this->actingAs($accountant)->post('/accounting/charges/bulk', ['program_id' => $program->id, 'fee_item_id' => $fee->id])->assertRedirect();
        $this->assertDatabaseCount('student_charges', 2);
        $this->post('/accounting/charges/bulk', ['program_id' => $program->id, 'fee_item_id' => $fee->id])->assertRedirect();
        $this->assertDatabaseCount('student_charges', 2);
    }

    public function test_accounting_can_edit_a_fee_schedule_without_changing_existing_bills(): void
    {
        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $program = Program::query()->create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $studentUser = User::factory()->create();
        $student = Student::query()->create(['user_id' => $studentUser->id, 'program_id' => $program->id, 'student_number' => '2026-1001', 'year_level' => 1, 'status' => 'active']);
        $fee = FeeItem::query()->create(['code' => 'TUITION-1', 'name' => 'First term tuition', 'amount' => '1000.00', 'is_active' => true, 'created_by' => $accountant->id]);
        $charge = StudentCharge::query()->create(['student_id' => $student->id, 'fee_item_id' => $fee->id, 'description' => $fee->name, 'amount' => $fee->amount, 'billed_by' => $accountant->id]);

        $this->actingAs($accountant)->put('/accounting/fees/'.$fee->id, [
            'code' => 'TUITION-2', 'name' => 'Updated tuition', 'amount' => '1200.00', 'academic_term_id' => null, 'due_on' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('fee_items', ['id' => $fee->id, 'code' => 'TUITION-2', 'name' => 'Updated tuition', 'amount' => '1200.00']);
        $this->assertDatabaseHas('student_charges', ['id' => $charge->id, 'description' => 'First term tuition', 'amount' => '1000.00']);
    }

    public function test_cancelling_an_or_keeps_it_visible_and_reverses_its_payment(): void
    {
        [$accountant, $studentUser, $charge, $payment, $booklet] = $this->makePaymentForReceiptAction();

        $this->actingAs($accountant)->patch('/accounting/payments/'.$payment->id.'/cancel', ['reason' => 'Wrong student account'])->assertRedirect();

        $this->assertDatabaseHas('student_payments', ['id' => $payment->id, 'status' => 'cancelled', 'cancellation_reason' => 'Wrong student account']);
        $this->get('/accounting/ledger')->assertInertia(fn (Assert $page) => $page->where('charges.0.paid', '0.00')->where('payments.0.status', 'cancelled'));
        $this->get('/accounting/receipts/'.$payment->id)->assertInertia(fn (Assert $page) => $page->where('receipt.status', 'cancelled'));
        $this->actingAs($studentUser)->get('/student/finance')->assertInertia(fn (Assert $page) => $page->where('charges.0.paid', '0.00')->where('payments.0.status', 'cancelled'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'accounting.receipt_cancelled']);
        $this->assertSame(10000, $booklet->fresh()->next_number, 'Cancelling an OR must not return its serial to the booklet.');
    }

    public function test_deleting_latest_or_returns_its_serial_to_the_booklet(): void
    {
        [$accountant, , $charge, $payment, $booklet] = $this->makePaymentForReceiptAction();

        $this->actingAs($accountant)->delete('/accounting/payments/'.$payment->id, ['reason' => 'Entered amount incorrectly'])->assertRedirect();

        $this->assertDatabaseMissing('student_payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'accounting.receipt_deleted']);
        $this->assertSame(10000, $booklet->fresh()->next_number, 'Deleting a receipt does not rewind the booklet sequence.');
        $this->assertDatabaseHas('available_receipt_booklet_numbers', ['receipt_booklet_id' => $booklet->id, 'serial_number' => 9999]);
        $this->assertSame('1000.00', number_format((float) $charge->fresh()->amount - (float) $charge->payments()->where('status', 'issued')->sum('amount'), 2, '.', ''));
        $this->post('/accounting/charges/'.$charge->id.'/payments', [
            'amount' => '300.00', 'method' => 'cash', 'received_on' => today()->toDateString(),
            'receipt_booklet_id' => $booklet->id, 'official_receipt_no' => $booklet->formatNumber(9999),
        ])->assertRedirect();
        $this->assertDatabaseHas('student_payments', ['receipt_booklet_id' => $booklet->id, 'official_receipt_no' => $booklet->formatNumber(9999)]);
        $this->assertDatabaseMissing('available_receipt_booklet_numbers', ['receipt_booklet_id' => $booklet->id, 'serial_number' => 9999]);
    }

    public function test_deleted_older_or_serial_can_be_reused_after_newer_serials_were_issued(): void
    {
        [$accountant, , $charge] = $this->makePaymentForReceiptAction();
        $booklet = ReceiptBooklet::query()->create(['booklet_code' => 'HOLE-BOOKLET', 'cashier_id' => $accountant->id, 'prefix' => 'OR-', 'start_number' => 1001, 'end_number' => 1100, 'next_number' => 1003, 'number_padding' => 4, 'status' => 'active']);
        $first = StudentPayment::query()->create(['student_charge_id' => $charge->id, 'receipt_booklet_id' => $booklet->id, 'amount' => '100.00', 'method' => 'cash', 'received_on' => today(), 'recorded_by' => $accountant->id, 'official_receipt_no' => 'OR-1001']);
        StudentPayment::query()->create(['student_charge_id' => $charge->id, 'receipt_booklet_id' => $booklet->id, 'amount' => '100.00', 'method' => 'cash', 'received_on' => today(), 'recorded_by' => $accountant->id, 'official_receipt_no' => 'OR-1002']);

        $this->actingAs($accountant)->delete('/accounting/payments/'.$first->id, ['reason' => 'Correct a misissued receipt'])->assertRedirect();
        $this->assertSame(1003, $booklet->fresh()->next_number);
        $this->assertDatabaseHas('available_receipt_booklet_numbers', ['receipt_booklet_id' => $booklet->id, 'serial_number' => 1001]);

        $this->post('/accounting/charges/'.$charge->id.'/payments', [
            'amount' => '100.00', 'method' => 'cash', 'received_on' => today()->toDateString(),
            'receipt_booklet_id' => $booklet->id, 'official_receipt_no' => 'OR-1001',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_payments', ['receipt_booklet_id' => $booklet->id, 'official_receipt_no' => 'OR-1001']);
        $this->assertDatabaseMissing('available_receipt_booklet_numbers', ['receipt_booklet_id' => $booklet->id, 'serial_number' => 1001]);
    }

    public function test_cashier_can_enter_a_unique_official_receipt_number(): void
    {
        [$accountant, , $charge] = $this->makePaymentForReceiptAction();
        $booklet = ReceiptBooklet::query()->create(['booklet_code' => 'CASH-02', 'cashier_id' => $accountant->id, 'prefix' => 'CASH-02-', 'start_number' => 1045, 'end_number' => 1046, 'next_number' => 1045, 'number_padding' => 4, 'status' => 'active']);
        $data = ['amount' => '300.00', 'method' => 'cash', 'received_on' => today()->toDateString(), 'receipt_booklet_id' => $booklet->id, 'official_receipt_no' => 'CASH-02-1045'];

        $this->actingAs($accountant)->post('/accounting/charges/'.$charge->id.'/payments', $data)->assertRedirect();
        $this->assertDatabaseHas('student_payments', ['official_receipt_no' => 'CASH-02-1045', 'recorded_by' => $accountant->id]);

        $this->post('/accounting/charges/'.$charge->id.'/payments', $data)->assertSessionHasErrors('official_receipt_no');
    }

    public function test_accounting_can_assign_booklets_and_cannot_overlap_serial_ranges(): void
    {
        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $this->actingAs($accountant)->post('/accounting/receipt-booklets', ['booklet_code' => 'BOOK-1', 'cashier_id' => $accountant->id, 'prefix' => 'OR-', 'start_number' => 1, 'end_number' => 50, 'number_padding' => 4])->assertRedirect();
        $this->assertDatabaseHas('receipt_booklets', ['booklet_code' => 'BOOK-1', 'cashier_id' => $accountant->id, 'next_number' => 1, 'status' => 'active']);
        $this->post('/accounting/receipt-booklets', ['booklet_code' => 'BOOK-2', 'cashier_id' => $accountant->id, 'prefix' => 'OR-', 'start_number' => 40, 'end_number' => 60, 'number_padding' => 4])->assertSessionHasErrors('start_number');
        $this->assertDatabaseCount('receipt_booklets', 1);
    }

    /** @return array{User, User, StudentCharge, StudentPayment, ReceiptBooklet} */
    private function makePaymentForReceiptAction(): array
    {
        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $program = Program::query()->create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $studentUser = User::factory()->create();
        $student = Student::query()->create(['user_id' => $studentUser->id, 'program_id' => $program->id, 'student_number' => '2026-2001', 'year_level' => 1, 'status' => 'active']);
        $charge = StudentCharge::query()->create(['student_id' => $student->id, 'description' => 'Tuition fee', 'amount' => '1000.00', 'billed_by' => $accountant->id]);
        $booklet = ReceiptBooklet::query()->create(['booklet_code' => 'ACTION-BOOKLET', 'cashier_id' => $accountant->id, 'prefix' => 'ACX-'.today()->format('Y').'-', 'start_number' => 9999, 'end_number' => 10000, 'next_number' => 10000, 'number_padding' => 6, 'status' => 'active']);
        $payment = StudentPayment::query()->create(['student_charge_id' => $charge->id, 'receipt_booklet_id' => $booklet->id, 'amount' => '250.00', 'method' => 'cash', 'received_on' => today(), 'recorded_by' => $accountant->id, 'official_receipt_no' => $booklet->formatNumber(9999)]);

        return [$accountant, $studentUser, $charge, $payment, $booklet];
    }

    public function test_accounting_routes_are_restricted_and_student_sees_only_own_finance_records(): void
    {
        $registrar = User::factory()->create();
        $registrar->syncRoles([Role::Registrar]);
        $this->actingAs($registrar)->get('/accounting/ledger')->assertForbidden();
        $this->get('/accounting/receipt-management')->assertForbidden();
        $this->post('/accounting/fees', ['code' => 'NOPE', 'name' => 'Not allowed', 'amount' => '1.00'])->assertForbidden();
        $this->post('/accounting/charges/bulk', [])->assertForbidden();

        $first = User::factory()->create();
        $first->syncRoles([Role::Student]);
        $this->actingAs($first)->get('/student/finance')->assertInertia(fn (Assert $page) => $page->has('charges', 0)->has('payments', 0));

        $accountant = User::factory()->create();
        $accountant->syncRoles([Role::AccountingStaff]);
        $this->actingAs($accountant)->get('/accounting/receipt-management')->assertOk()->assertInertia(fn (Assert $page) => $page->component('accounting/receipts')->where('payments.total', 0));

    }
}
