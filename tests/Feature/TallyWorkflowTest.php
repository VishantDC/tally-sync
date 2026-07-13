<?php

use App\Models\FeeReceipt;
use App\Models\Student;
use App\Models\TallySyncHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('connects to tally and lists companies', function () {
    Http::fake([
        'http://127.0.0.1:9000' => Http::response(
            '<ENVELOPE><HEADER><STATUS>1</STATUS></HEADER><BODY><DATA><COLLECTION><COMPANY><NAME>Test Co</NAME></COMPANY></COLLECTION></DATA></BODY></ENVELOPE>',
            200
        ),
    ]);

    $this->post(route('tally.connect'), ['tally_url' => 'http://127.0.0.1:9000'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status')
        ->assertSessionHas('tally_company_name', 'Test Co');

    expect(TallySyncHistory::query()->where('operation', 'FETCH COMPANIES')->where('success', true)->exists())->toBeTrue();
});

it('selects an active tally company', function () {
    $this->withSession([
        'tally_url' => 'http://127.0.0.1:9000',
        'tally_companies' => [
            ['company_name' => 'Acme Pvt Ltd'],
            ['company_name' => 'Test Co'],
        ],
    ])->post(route('tally.select-company'), [
        'company_name' => 'Acme Pvt Ltd',
    ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('tally_company_name', 'Acme Pvt Ltd');
});

it('creates a student and syncs ledger to tally', function () {
    Http::fake([
        'http://127.0.0.1:9000' => Http::response(
            '<ENVELOPE><HEADER><STATUS>1</STATUS></HEADER><BODY><DATA><CREATED>1</CREATED><ALTERED>0</ALTERED><ERRORS>0</ERRORS></DATA></BODY></ENVELOPE>',
            200
        ),
    ]);

    $this->withSession([
        'tally_url' => 'http://127.0.0.1:9000',
        'tally_company_name' => 'Test Co',
    ])->post(route('students.store'), [
        'name' => 'John Doe',
        'admission_no' => 'ADM001',
        'mobile' => '9876543210',
        'parent_name' => 'Jane Doe',
        'address' => '123 Main St',
        'course' => 'BCA',
        'batch' => '2026-A',
        'total_fees' => 50000,
        'admission_date' => '2026-07-01',
        'status' => 'active',
    ])->assertRedirect(route('students.index'));

    $student = Student::with('tallySync')->first();
    expect($student)->not->toBeNull()
        ->and($student->name)->toBe('John Doe')
        ->and($student->tallySync?->ledger_name)->toBe('John Doe')
        ->and($student->tallySync?->synced_at)->not->toBeNull();

    expect(TallySyncHistory::query()->where('direction', 'push')->where('operation', 'STUDENT LEDGER SYNC')->where('success', true)->exists())->toBeTrue();
});

it('creates a fee receipt and syncs voucher to tally', function () {
    Http::fake([
        'http://127.0.0.1:9000' => Http::response(
            '<RESPONSE><CREATED>1</CREATED><ALTERED>0</ALTERED><ERRORS>0</ERRORS></RESPONSE>',
            200
        ),
    ]);

    $student = Student::create([
        'name' => 'John Doe',
        'admission_no' => 'ADM001',
        'mobile' => '9876543210',
        'parent_name' => 'Jane Doe',
        'address' => '123 Main St',
        'course' => 'BCA',
        'batch' => '2026-A',
        'total_fees' => 50000,
        'admission_date' => '2026-07-01',
        'status' => 'active',
    ]);
    $student->tallySync()->create(['ledger_name' => 'John Doe']);

    $this->withSession([
        'tally_url' => 'http://127.0.0.1:9000',
        'tally_company_name' => 'Test Co',
    ])->post(route('fee-receipts.store'), [
        'student_id' => $student->id,
        'receipt_number' => 'RCP001',
        'receipt_date' => '2026-07-01',
        'amount_paid' => 10000,
        'payment_mode' => 'cash',
        'remarks' => 'First installment',
    ])->assertRedirect(route('fee-receipts.index'));

    $receipt = FeeReceipt::first();
    expect($receipt)->not->toBeNull()
        ->and($receipt->amount_paid)->toBe('10000.00')
        ->and($receipt->tally_synced_at)->not->toBeNull();

    expect(TallySyncHistory::query()->where('direction', 'push')->where('operation', 'FEE RECEIPT VOUCHER')->where('success', true)->exists())->toBeTrue();
});

it('rejects fee receipt exceeding student balance', function () {
    $student = Student::create([
        'name' => 'John Doe',
        'admission_no' => 'ADM001',
        'mobile' => '9876543210',
        'parent_name' => 'Jane Doe',
        'address' => '123 Main St',
        'course' => 'BCA',
        'batch' => '2026-A',
        'total_fees' => 5000,
        'admission_date' => '2026-07-01',
        'status' => 'active',
    ]);

    $this->post(route('fee-receipts.store'), [
        'student_id' => $student->id,
        'receipt_number' => 'RCP002',
        'receipt_date' => '2026-07-01',
        'amount_paid' => 10000,
        'payment_mode' => 'cash',
    ])->assertSessionHasErrors('amount_paid');
});

it('reports tally voucher import errors from response format', function () {
    Http::fake([
        'http://127.0.0.1:9000' => Http::response(
            '<RESPONSE><CREATED>0</CREATED><ALTERED>0</ALTERED><ERRORS>1</ERRORS></RESPONSE>',
            200
        ),
    ]);

    $student = Student::create([
        'name' => 'John Doe',
        'admission_no' => 'ADM001',
        'mobile' => '9876543210',
        'parent_name' => 'Jane Doe',
        'address' => '123 Main St',
        'course' => 'BCA',
        'batch' => '2026-A',
        'total_fees' => 50000,
        'admission_date' => '2026-07-01',
        'status' => 'active',
    ]);
    $student->tallySync()->create(['ledger_name' => 'John Doe']);

    $this->withSession([
        'tally_url' => 'http://127.0.0.1:9000',
        'tally_company_name' => 'Test Co',
    ])->post(route('fee-receipts.store'), [
        'student_id' => $student->id,
        'receipt_number' => 'RCP001',
        'receipt_date' => '2026-07-01',
        'amount_paid' => 10000,
        'payment_mode' => 'cash',
    ])->assertRedirect(route('fee-receipts.index'));

    $receipt = FeeReceipt::first();
    expect($receipt->tally_synced_at)->toBeNull()
        ->and($receipt->tally_sync_error)->toContain('Tally import failed');

    expect(TallySyncHistory::query()->where('direction', 'push')->where('success', false)->exists())->toBeTrue();
});

it('pulls sundry debtor ledgers as students and receipts as fee receipts', function () {
    Http::fake([
        'http://127.0.0.1:9000' => Http::sequence()
            ->push(
                '<ENVELOPE><HEADER><STATUS>1</STATUS></HEADER><BODY><DATA><COLLECTION>
                    <LEDGER NAME="Cash"><NAME>Cash</NAME><PARENT>Cash-in-Hand</PARENT><OPENINGBALANCE>1000.00</OPENINGBALANCE><CLOSINGBALANCE>1500.00</CLOSINGBALANCE><GUID>g1</GUID></LEDGER>
                    <LEDGER NAME="John Doe"><NAME>John Doe</NAME><PARENT>Sundry Debtors</PARENT><OPENINGBALANCE>5000.00 Dr</OPENINGBALANCE><CLOSINGBALANCE>4000.00 Dr</CLOSINGBALANCE><GUID>g2</GUID></LEDGER>
                </COLLECTION></DATA></BODY></ENVELOPE>',
                200
            )
            ->push(
                '<ENVELOPE><HEADER><STATUS>1</STATUS></HEADER><BODY><DATA><COLLECTION>
                    <VOUCHER REMOTEID="r1" VCHTYPE="Receipt">
                        <DATE>20260709</DATE>
                        <GUID>guid-1</GUID>
                        <VOUCHERTYPENAME>Receipt</VOUCHERTYPENAME>
                        <VOUCHERNUMBER>RCP001</VOUCHERNUMBER>
                        <ALLLEDGERENTRIES.LIST>
                            <LEDGERNAME>Cash</LEDGERNAME>
                            <ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE>
                            <ISPARTYLEDGER>Yes</ISPARTYLEDGER>
                            <AMOUNT>-10000.00</AMOUNT>
                        </ALLLEDGERENTRIES.LIST>
                        <ALLLEDGERENTRIES.LIST>
                            <LEDGERNAME>John Doe</LEDGERNAME>
                            <ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE>
                            <ISPARTYLEDGER>Yes</ISPARTYLEDGER>
                            <AMOUNT>10000.00</AMOUNT>
                        </ALLLEDGERENTRIES.LIST>
                    </VOUCHER>
                </COLLECTION></DATA></BODY></ENVELOPE>',
                200
            ),
    ]);

    $this->withSession([
        'tally_url' => 'http://127.0.0.1:9000',
        'tally_company_name' => 'Test Co',
    ])->post(route('tally.pull'), [
        'from_date' => '2026-07-01',
        'to_date' => '2026-07-31',
    ])->assertRedirect(route('dashboard'));

    $student = Student::with('tallySync')->where('name', 'John Doe')->first();
    $receipt = FeeReceipt::first();

    expect(Student::query()->where('name', 'Cash')->exists())->toBeFalse()
        ->and($student)->not->toBeNull()
        ->and($student->tallySync?->ledger_name)->toBe('John Doe')
        ->and((float) $student->total_fees)->toBe(5000.0)
        ->and($receipt)->not->toBeNull()
        ->and($receipt->receipt_number)->toBe('RCP001')
        ->and($receipt->student_id)->toBe($student->id)
        ->and($receipt->amount_paid)->toBe('10000.00')
        ->and($receipt->tally_synced_at)->not->toBeNull()
        ->and(TallySyncHistory::query()->where('operation', 'PULL LEDGERS')->where('success', true)->exists())->toBeTrue()
        ->and(TallySyncHistory::query()->where('operation', 'PULL VOUCHERS')->where('success', true)->exists())->toBeTrue();
});
