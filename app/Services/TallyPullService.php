<?php

namespace App\Services;

use App\Exceptions\TallyException;
use App\Models\FeeReceipt;
use App\Models\Student;
use App\Models\StudentTallySync;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class TallyPullService extends AbstractTallyService
{
    public function sendXml(string $xml, string $context, array $meta = []): array
    {
        $responseBody = null;
        $result = null;

        try {
            $result = $this->postToTally($xml, $context);
            $responseBody = $result['raw'];

            $history = $this->recordHistory([
                'direction' => 'pull',
                'operation' => $context,
                'entity_type' => $meta['entity_type'] ?? null,
                'entity_id' => $meta['entity_id'] ?? null,
                'company_name' => $this->currentCompany(),
                'tally_url' => $result['tally_url'],
                'request_xml' => $xml,
                'response_raw' => $responseBody,
                'status' => $result['status'] !== '' ? $result['status'] : null,
                'created_count' => $result['created'],
                'altered_count' => $result['altered'],
                'errors_count' => $result['errors'],
                'success' => true,
                'error_message' => null,
                'meta' => $meta['meta'] ?? null,
            ]);

            $result['history_id'] = $history->id;

            Log::info("========== TALLY {$context} SUCCESS ==========", [
                'history_id' => $history->id,
            ]);

            return $result;
        } catch (TallyException $e) {
            $this->recordHistory([
                'direction' => 'pull',
                'operation' => $context,
                'entity_type' => $meta['entity_type'] ?? null,
                'entity_id' => $meta['entity_id'] ?? null,
                'company_name' => $this->currentCompany(),
                'tally_url' => $this->resolveUrl(),
                'request_xml' => $xml,
                'response_raw' => $responseBody ?? ($result['raw'] ?? null),
                'status' => $result['status'] ?? null,
                'created_count' => $result['created'] ?? 0,
                'altered_count' => $result['altered'] ?? 0,
                'errors_count' => max(1, $result['errors'] ?? 1),
                'success' => false,
                'error_message' => $e->getMessage(),
                'meta' => $meta['meta'] ?? null,
            ]);
            Log::error("========== TALLY {$context} FAILED ==========", ['message' => $e->getMessage()]);
            throw $e;
        } catch (\Throwable $e) {
            $this->recordHistory([
                'direction' => 'pull',
                'operation' => $context,
                'entity_type' => $meta['entity_type'] ?? null,
                'entity_id' => $meta['entity_id'] ?? null,
                'company_name' => $this->currentCompany(),
                'tally_url' => $this->resolveUrl(),
                'request_xml' => $xml,
                'response_raw' => $responseBody,
                'status' => null,
                'created_count' => 0,
                'altered_count' => 0,
                'errors_count' => 1,
                'success' => false,
                'error_message' => $e->getMessage(),
                'meta' => $meta['meta'] ?? null,
            ]);
            Log::error("========== TALLY {$context} FAILED ==========", [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new TallyException('Unable to communicate with Tally. '.$e->getMessage(), 0, $e);
        }
    }

    public function financialYearDateRange(?string $financialYear = null): array
    {
        $fy = $financialYear ?: config('tally.financial_year', '2026-27');
        if (preg_match('/^(\d{4})\s*[-–]\s*(\d{2}|\d{4})$/', $fy, $m)) {
            $startYear = (int) $m[1];
            $endYear = strlen($m[2]) === 2 ? (int) ('20'.$m[2]) : (int) $m[2];

            return [
                'from' => Carbon::create($startYear, 4, 1)->startOfDay(),
                'to' => Carbon::create($endYear, 3, 31)->endOfDay(),
            ];
        }

        return [
            'from' => now()->startOfYear(),
            'to' => now()->endOfYear(),
        ];
    }

    public function fetchCompanies(?string $tallyUrl = null): array
    {
        if ($tallyUrl) {
            session(['tally_url' => rtrim($tallyUrl, '/')]);
        }

        $requests = [
            <<<'XML'
<ENVELOPE>
<HEADER>
    <VERSION>1</VERSION>
    <TALLYREQUEST>Export</TALLYREQUEST>
    <TYPE>Collection</TYPE>
    <ID>List of Companies</ID>
</HEADER>
<BODY>
    <DESC>
    <STATICVARIABLES>
        <SVEXPORTFORMAT>$$SysName:XML</SVEXPORTFORMAT>
    </STATICVARIABLES>
    </DESC>
</BODY>
</ENVELOPE>
XML,
        ];

        $companies = [];
        $lastHistoryId = null;

        foreach ($requests as $xml) {
            $result = $this->sendXml($xml, 'FETCH COMPANIES');
            $lastHistoryId = $result['history_id'] ?? $lastHistoryId;
            $companies = [];
            foreach ($this->extractCompanyNames($result['xml']) as $name) {
                $name = trim($name);
                if ($name !== '' && ! is_numeric($name)) {
                    $companies[] = ['company_name' => $name];
                }
            }

            if ($companies !== []) {
                break;
            }
        }

        if ($lastHistoryId) {
            $this->updateHistoryMeta($lastHistoryId, ['companies_count' => count($companies)]);
        }

        return $companies;
    }

    public function pullData(?Carbon $from = null, ?Carbon $to = null): array
    {
        $students = $this->pullLedgersAsStudents();
        $receipts = $this->pullVouchersAsFeeReceipts($from, $to);

        return [
            'students' => $students,
            'receipts' => $receipts,
            'ledgers' => $students,
            'vouchers' => $receipts,
        ];
    }

    public function pullLedgersAsStudents(): array
    {
        $company = $this->requireCompany();
        $companyEscaped = $this->escapeXml($company);
        $ledgerParent = config('tally.ledger_parent', 'Sundry Debtors');

        $xml = <<<XML
<ENVELOPE>
 <HEADER>
  <VERSION>1</VERSION>
  <TALLYREQUEST>Export</TALLYREQUEST>
  <TYPE>Collection</TYPE>
  <ID>Ledger</ID>
 </HEADER>
 <BODY>
  <DESC>
   <STATICVARIABLES>
    <SVEXPORTFORMAT>\$\$SysName:XML</SVEXPORTFORMAT>
    <SVCURRENTCOMPANY>{$companyEscaped}</SVCURRENTCOMPANY>
   </STATICVARIABLES>
  </DESC>
 </BODY>
</ENVELOPE>
XML;

        $result = $this->sendXml($xml, 'PULL LEDGERS');
        $ledgers = array_values(array_filter(
            $this->parseLedgersFromXml($result['xml']),
            fn (array $ledger) => strcasecmp($ledger['parent'], $ledgerParent) === 0
        ));

        $saved = 0;
        DB::transaction(function () use ($ledgers, &$saved) {
            foreach ($ledgers as $ledger) {
                if ($this->upsertStudentFromLedger($ledger)) {
                    $saved++;
                }
            }
        });

        if (isset($result['history_id'])) {
            $this->updateHistoryMeta($result['history_id'], [
                'parsed_count' => count($ledgers),
                'saved_count' => $saved,
                'target' => 'students',
                'ledger_parent' => $ledgerParent,
            ]);
        }

        return [
            'parsed' => count($ledgers),
            'saved' => $saved,
            'history_id' => $result['history_id'] ?? null,
        ];
    }

    public function pullVouchersAsFeeReceipts(?Carbon $from = null, ?Carbon $to = null): array
    {
        $company = $this->requireCompany();
        $range = $this->financialYearDateRange();
        $from ??= $range['from'];
        $to ??= $range['to'];

        $ledgerToStudent = StudentTallySync::query()
            ->whereNotNull('ledger_name')
            ->pluck('student_id', 'ledger_name')
            ->all();

        $parsed = 0;
        $saved = 0;
        $historyIds = [];
        $receiptType = config('tally.receipt_voucher_type', 'Receipt');

        foreach ($this->monthRanges($from, $to) as $chunk) {
            $result = $this->exportDayBook($company, $chunk['from'], $chunk['to']);
            if (isset($result['history_id'])) {
                $historyIds[] = $result['history_id'];
            }

            $vouchers = array_values(array_filter(
                $this->parseVouchersFromXml($result['xml']),
                fn (array $voucher) => strcasecmp((string) ($voucher['voucher_type'] ?? ''), $receiptType) === 0
            ));

            $parsed += count($vouchers);

            DB::transaction(function () use ($vouchers, $ledgerToStudent, &$saved) {
                foreach ($vouchers as $voucherData) {
                    if ($this->upsertFeeReceiptFromVoucher($voucherData, $ledgerToStudent)) {
                        $saved++;
                    }
                }
            });
        }

        return [
            'parsed' => $parsed,
            'saved' => $saved,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'history_id' => $historyIds[0] ?? null,
            'history_ids' => $historyIds,
        ];
    }

    private function exportDayBook(string $company, Carbon $from, Carbon $to): array
    {
        $companyEscaped = $this->escapeXml($company);
        $fromDate = $from->format('Ymd');
        $toDate = $to->format('Ymd');

        $xml = <<<XML
<ENVELOPE>
 <HEADER>
  <TALLYREQUEST>Export Data</TALLYREQUEST>
 </HEADER>
 <BODY>
  <EXPORTDATA>
   <REQUESTDESC>
    <REPORTNAME>Day Book</REPORTNAME>
    <STATICVARIABLES>
     <SVEXPORTFORMAT>\$\$SysName:XML</SVEXPORTFORMAT>
     <SVCURRENTCOMPANY>{$companyEscaped}</SVCURRENTCOMPANY>
     <SVFROMDATE>{$fromDate}</SVFROMDATE>
     <SVTODATE>{$toDate}</SVTODATE>
    </STATICVARIABLES>
   </REQUESTDESC>
  </EXPORTDATA>
 </BODY>
</ENVELOPE>
XML;

        return $this->sendXml($xml, 'PULL VOUCHERS', [
            'meta' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'report' => 'Day Book',
                'target' => 'fee_receipts',
            ],
        ]);
    }

    private function monthRanges(Carbon $from, Carbon $to): array
    {
        $ranges = [];
        $cursor = $from->copy()->startOfMonth();
        $end = $to->copy()->endOfDay();

        while ($cursor->lte($end)) {
            $chunkStart = $cursor->copy()->max($from->copy()->startOfDay());
            $chunkEnd = $cursor->copy()->endOfMonth()->min($end);
            $ranges[] = [
                'from' => $chunkStart,
                'to' => $chunkEnd,
            ];
            $cursor->addMonth()->startOfMonth();
        }

        return $ranges;
    }

    private function upsertStudentFromLedger(array $ledger): ?Student
    {
        $name = trim($ledger['name']);
        if ($name === '') {
            return null;
        }

        $opening = abs((float) $ledger['opening_balance']);
        $closing = abs((float) $ledger['closing_balance']);
        $totalFees = max($opening, $closing);

        $sync = StudentTallySync::query()->where('ledger_name', $name)->first();
        $student = $sync?->student ?? Student::query()->where('name', $name)->first();

        if ($student) {
            $student->update([
                'name' => $name,
                'total_fees' => max((float) $student->total_fees, $totalFees),
                'status' => 'active',
            ]);
        } else {
            $student = Student::create([
                'name' => $name,
                'admission_no' => $this->makePulledAdmissionNo($name),
                'mobile' => '0000000000',
                'parent_name' => 'N/A',
                'address' => 'Imported from Tally',
                'course' => 'N/A',
                'batch' => config('tally.financial_year', 'N/A'),
                'total_fees' => $totalFees,
                'admission_date' => now()->toDateString(),
                'status' => 'active',
            ]);
        }

        $student->tallySync()->updateOrCreate(
            ['student_id' => $student->id],
            [
                'ledger_name' => $name,
                'synced_at' => now(),
                'sync_error' => null,
            ]
        );

        return $student;
    }

    private function upsertFeeReceiptFromVoucher(array $voucher, array $ledgerToStudent): ?FeeReceipt
    {
        $mapped = $this->mapReceiptVoucher($voucher);
        if ($mapped === null) {
            return null;
        }

        $studentId = $ledgerToStudent[$mapped['party_ledger']] ?? null;
        if (! $studentId) {
            $student = Student::query()->where('name', $mapped['party_ledger'])->first();
            $studentId = $student?->id;
        }

        if (! $studentId) {
            return null;
        }

        return FeeReceipt::updateOrCreate(
            ['receipt_number' => $mapped['receipt_number']],
            [
                'student_id' => $studentId,
                'receipt_date' => $mapped['receipt_date'],
                'amount_paid' => $mapped['amount'],
                'payment_mode' => $mapped['payment_mode'],
                'payment_ledger' => $mapped['payment_ledger'],
                'remarks' => $mapped['remarks'],
                'tally_synced_at' => now(),
                'tally_sync_error' => null,
            ]
        );
    }

    private function mapReceiptVoucher(array $voucher): ?array
    {
        if (empty($voucher['voucher_number']) || empty($voucher['voucher_date'])) {
            return null;
        }

        $paymentNames = array_values(array_filter([
            config('tally.payment_ledgers.cash'),
            config('tally.payment_ledgers.bank'),
            'Cash',
            'Bank Account',
            'Bank',
        ]));

        $partyLedger = null;
        $paymentLedger = null;
        $amount = 0.0;

        foreach ($voucher['entries'] as $entry) {
            $name = $entry['ledger_name'];
            $isPayment = in_array($name, $paymentNames, true) || $entry['is_deemed_positive'];

            if ($isPayment && in_array($name, $paymentNames, true)) {
                $paymentLedger = $name;
                continue;
            }

            if (! $entry['is_deemed_positive'] && ! in_array($name, $paymentNames, true)) {
                $partyLedger = $name;
                $amount = abs((float) $entry['amount']);
            }
        }

        if ($partyLedger === null) {
            foreach ($voucher['entries'] as $entry) {
                if (! in_array($entry['ledger_name'], $paymentNames, true)) {
                    $partyLedger = $entry['ledger_name'];
                    $amount = abs((float) $entry['amount']);
                    break;
                }
            }
        }

        if ($paymentLedger === null) {
            foreach ($voucher['entries'] as $entry) {
                if (in_array($entry['ledger_name'], $paymentNames, true)) {
                    $paymentLedger = $entry['ledger_name'];
                    break;
                }
            }
        }

        if ($partyLedger === null || $amount <= 0) {
            return null;
        }

        $paymentLedger ??= config('tally.payment_ledgers.cash', 'Cash');
        $bankLedger = config('tally.payment_ledgers.bank', 'Bank Account');
        $paymentMode = strcasecmp($paymentLedger, $bankLedger) === 0 || stripos($paymentLedger, 'bank') !== false
            ? 'bank'
            : 'cash';

        return [
            'receipt_number' => (string) $voucher['voucher_number'],
            'receipt_date' => $voucher['voucher_date'],
            'amount' => $amount,
            'party_ledger' => $partyLedger,
            'payment_ledger' => $paymentLedger,
            'payment_mode' => $paymentMode,
            'remarks' => $voucher['narration'] ?: 'Imported from Tally',
        ];
    }

    private function makePulledAdmissionNo(string $name): string
    {
        $base = 'TLY-'.strtoupper(substr(md5($name), 0, 8));
        $candidate = $base;
        $i = 1;
        while (Student::query()->where('admission_no', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    private function extractCompanyNames(SimpleXMLElement $xmlResponse): array
    {
        foreach (['//COMPANY/@NAME', '//COMPANY/NAME', '//NAME'] as $xp) {
            $found = @array_map('strval', (array) $xmlResponse->xpath($xp) ?: []);
            $found = array_values(array_filter(array_map('trim', $found), fn ($n) => $n !== '' && ! is_numeric($n)));
            if (! empty($found)) {
                return $found;
            }
        }

        return [];
    }

    private function parseLedgersFromXml(SimpleXMLElement $xml): array
    {
        $ledgers = [];
        foreach ($xml->xpath('//LEDGER') ?: [] as $node) {
            $name = trim((string) ($node['NAME'] ?? $node->NAME ?? ''));
            if ($name === '') {
                continue;
            }

            $ledgers[] = [
                'name' => $name,
                'guid' => trim((string) ($node->GUID ?? '')),
                'parent' => trim(preg_replace('/[\x00-\x1F]/u', '', (string) ($node->PARENT ?? '')) ?? ''),
                'opening_balance' => $this->parseAmount((string) (
                    $node->OPENINGBALANCE
                    ?? $node->LEDOPENINGBALANCE
                    ?? $node->TBALOPENING
                    ?? '0'
                )),
                'closing_balance' => $this->parseAmount((string) ($node->CLOSINGBALANCE ?? '0')),
            ];
        }

        return $ledgers;
    }

    private function parseVouchersFromXml(SimpleXMLElement $xml): array
    {
        $vouchers = [];
        foreach ($xml->xpath('//VOUCHER') ?: [] as $node) {
            $voucherNumber = trim((string) ($node->VOUCHERNUMBER ?? ''));
            $voucherType = trim((string) ($node->VOUCHERTYPENAME ?? $node['VCHTYPE'] ?? ''));
            $dateRaw = trim((string) ($node->DATE ?? ''));
            $guid = trim((string) ($node->GUID ?? $node['GUID'] ?? $node['SENDERID'] ?? ''));
            $remoteId = trim((string) ($node['REMOTEID'] ?? $node->REMOTEID ?? ''));
            $narration = trim((string) ($node->NARRATION ?? ''));

            $entries = [];
            foreach ($node->xpath('.//ALLLEDGERENTRIES.LIST') ?: [] as $entryNode) {
                $ledgerName = trim((string) ($entryNode->LEDGERNAME ?? ''));
                if ($ledgerName === '') {
                    continue;
                }

                $entries[] = [
                    'ledger_name' => $ledgerName,
                    'amount' => $this->parseAmount((string) ($entryNode->AMOUNT ?? '0')),
                    'is_deemed_positive' => strcasecmp((string) ($entryNode->ISDEEMEDPOSITIVE ?? 'No'), 'Yes') === 0,
                    'is_party_ledger' => strcasecmp((string) ($entryNode->ISPARTYLEDGER ?? 'No'), 'Yes') === 0,
                ];
            }

            if ($voucherNumber === '' && $guid === '' && $entries === []) {
                continue;
            }

            $vouchers[] = [
                'guid' => $guid !== '' ? $guid : null,
                'remote_id' => $remoteId !== '' ? $remoteId : null,
                'voucher_number' => $voucherNumber !== '' ? $voucherNumber : null,
                'voucher_type' => $voucherType !== '' ? $voucherType : null,
                'voucher_date' => $this->parseTallyDate($dateRaw),
                'narration' => $narration !== '' ? $narration : null,
                'entries' => $entries,
            ];
        }

        return $vouchers;
    }

    private function parseAmount(string $value): float
    {
        $value = trim(str_ireplace(['Dr', 'Cr', ','], '', $value));

        return ($value !== '' && is_numeric($value)) ? (float) $value : 0.0;
    }

    private function parseTallyDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{8}$/', $value)) {
            return Carbon::createFromFormat('Ymd', $value)->toDateString();
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
