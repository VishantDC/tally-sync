<?php

namespace App\Services;

use App\Exceptions\TallyException;
use App\Models\FeeReceipt;
use App\Models\Student;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TallyPushService extends AbstractTallyService
{
    public function sendXml(string $xml, string $context, array $meta = []): array
    {
        $responseBody = null;
        $result = null;

        try {
            $result = $this->postToTally($xml, $context);
            $responseBody = $result['raw'];

            if ($result['errors'] > 0) {
                $errorMessage = $this->buildImportFailureMessage($result['xml'], $result);
                Log::error("Tally import errors [{$context}]", [
                    'message' => $errorMessage,
                    'created' => $result['created'],
                    'altered' => $result['altered'],
                    'errors' => $result['errors'],
                    'details' => $this->extractTallyImportErrors($result['xml']),
                ]);
                throw new TallyException($errorMessage);
            }

            if ($result['created'] === 0 && $result['altered'] === 0) {
                $errorMessage = $this->buildImportFailureMessage($result['xml'], $result);
                Log::error("Tally import produced no changes [{$context}]", [
                    'message' => $errorMessage,
                    'created' => $result['created'],
                    'altered' => $result['altered'],
                    'errors' => $result['errors'],
                ]);
                throw new TallyException($errorMessage);
            }

            $history = $this->recordHistory([
                'direction' => 'push',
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
                'altered' => $result['altered'],
                'created' => $result['created'],
                'history_id' => $history->id,
            ]);

            return $result;
        } catch (TallyException $e) {
            $this->recordHistory([
                'direction' => 'push',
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
                'direction' => 'push',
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

    public function syncStudentLedger(Student $student, bool $isNew): array
    {
        $company = $this->requireCompany();
        $newName = $student->name;
        $ledgerName = $student->tallySync?->ledger_name;
        $oldName = $isNew ? $newName : ($ledgerName ?: $newName);
        $action = $isNew ? 'Create' : 'Alter';
        $outstanding = number_format((float) $student->balanceDue(), 2, '.', '');
        $parent = $this->escapeXml(config('tally.ledger_parent'));
        $companyEscaped = $this->escapeXml($company);
        $lookupEscaped = $this->escapeXml($oldName);
        $newNameEscaped = $this->escapeXml($newName);

        $xml = <<<XML
<ENVELOPE>
<HEADER>
    <TALLYREQUEST>Import Data</TALLYREQUEST>
</HEADER>
<BODY>
    <IMPORTDATA>
    <REQUESTDESC>
        <REPORTNAME>All Masters</REPORTNAME>
        <STATICVARIABLES>
        <SVCURRENTCOMPANY>{$companyEscaped}</SVCURRENTCOMPANY>
        </STATICVARIABLES>
    </REQUESTDESC>
    <REQUESTDATA>
        <TALLYMESSAGE xmlns:UDF="TallyUDF">
        <LEDGER NAME="{$lookupEscaped}" ACTION="{$action}">
            <NAME>{$newNameEscaped}</NAME>
            <PARENT>{$parent}</PARENT>
            <OPENINGBALANCE>{$outstanding} Dr</OPENINGBALANCE>
        </LEDGER>
        </TALLYMESSAGE>
    </REQUESTDATA>
    </IMPORTDATA>
</BODY>
</ENVELOPE>
XML;

        return $this->sendXml($xml, 'STUDENT LEDGER SYNC', [
            'entity_type' => Student::class,
            'entity_id' => $student->id,
        ]);
    }

    public function createReceiptVoucher(FeeReceipt $receipt): array
    {
        $company = $this->requireCompany();
        $receipt->loadMissing('student.tallySync');

        $student = $receipt->student;
        $ledgerName = $student->tallySync?->ledger_name ?: $student->name;
        $paymentLedger = $receipt->payment_ledger ?: config("tally.payment_ledgers.{$receipt->payment_mode}", 'Cash');
        $voucherType = config('tally.receipt_voucher_type', 'Receipt');
        $amount = number_format((float) $receipt->amount_paid, 2, '.', '');
        $date = $receipt->receipt_date->format('Ymd');

        $this->assertEducationalVoucherDate($receipt->receipt_date);

        $companyEscaped = $this->escapeXml($company);
        $paymentEscaped = $this->escapeXml($paymentLedger);
        $studentEscaped = $this->escapeXml($ledgerName);
        $voucherTypeEscaped = $this->escapeXml($voucherType);
        $voucherNumber = $this->escapeXml($receipt->receipt_number);
        $companyState = $this->escapeXml(config('tally.company_state', ''));

        $baseGuid = Str::uuid()->toString();
        $remoteId = "{$baseGuid}-00000000";
        $vchKey = "{$baseGuid}-0000b420:00000000";
        $guid = $remoteId;

        $xml = <<<XML
<ENVELOPE>
 <HEADER>
  <TALLYREQUEST>Import Data</TALLYREQUEST>
 </HEADER>
 <BODY>
  <IMPORTDATA>
   <REQUESTDESC>
    <REPORTNAME>Vouchers</REPORTNAME>
    <STATICVARIABLES>
     <SVCURRENTCOMPANY>{$companyEscaped}</SVCURRENTCOMPANY>
    </STATICVARIABLES>
   </REQUESTDESC>
   <REQUESTDATA>
    <TALLYMESSAGE xmlns:UDF="TallyUDF">
     <VOUCHER REMOTEID="{$remoteId}" VCHKEY="{$vchKey}" VCHTYPE="{$voucherTypeEscaped}" ACTION="Create" OBJVIEW="Accounting Voucher View">
      <DATE>{$date}</DATE>
      <GUID>{$guid}</GUID>
      <VOUCHERTYPENAME>{$voucherTypeEscaped}</VOUCHERTYPENAME>
      <VOUCHERNUMBER>{$voucherNumber}</VOUCHERNUMBER>
      <PERSISTEDVIEW>Accounting Voucher View</PERSISTEDVIEW>
      <ISOPTIONAL>No</ISOPTIONAL>
      <EFFECTIVEDATE>{$date}</EFFECTIVEDATE>
      <ISCANCELLED>No</ISCANCELLED>
      <ISINVOICE>No</ISINVOICE>
      <ISDELETED>No</ISDELETED>
      <ALLLEDGERENTRIES.LIST>
       <LEDGERNAME>{$paymentEscaped}</LEDGERNAME>
       <ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE>
       <ISPARTYLEDGER>No</ISPARTYLEDGER>
       <AMOUNT>-{$amount}</AMOUNT>
      </ALLLEDGERENTRIES.LIST>
      <ALLLEDGERENTRIES.LIST>
       <LEDGERNAME>{$studentEscaped}</LEDGERNAME>
       <ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE>
       <ISPARTYLEDGER>Yes</ISPARTYLEDGER>
       <AMOUNT>{$amount}</AMOUNT>
      </ALLLEDGERENTRIES.LIST>
     </VOUCHER>
    </TALLYMESSAGE>
    <TALLYMESSAGE xmlns:UDF="TallyUDF">
     <COMPANY>
      <REMOTECMPINFO.LIST MERGE="Yes">
       <NAME>{$baseGuid}</NAME>
       <REMOTECMPNAME>{$companyEscaped}</REMOTECMPNAME>
       <REMOTECMPSTATE>{$companyState}</REMOTECMPSTATE>
      </REMOTECMPINFO.LIST>
     </COMPANY>
    </TALLYMESSAGE>
   </REQUESTDATA>
  </IMPORTDATA>
 </BODY>
</ENVELOPE>
XML;

        return $this->sendXml($xml, 'FEE RECEIPT VOUCHER', [
            'entity_type' => FeeReceipt::class,
            'entity_id' => $receipt->id,
            'meta' => [
                'remote_id' => $remoteId,
                'guid' => $guid,
                'voucher_number' => $receipt->receipt_number,
            ],
        ]);
    }

    private function assertEducationalVoucherDate($date): void
    {
        if (! config('tally.educational_mode', true)) {
            return;
        }

        $day = (int) $date->day;
        $lastDay = (int) $date->daysInMonth;
        if (in_array($day, [1, 2, $lastDay], true)) {
            return;
        }

        throw new TallyException(sprintf(
            'Tally Educational Mode only allows vouchers on the 1st, 2nd, or last day of the month. Use %s, %s, or %s instead of %s.',
            $date->copy()->startOfMonth()->toDateString(),
            $date->copy()->startOfMonth()->addDay()->toDateString(),
            $date->copy()->endOfMonth()->toDateString(),
            $date->toDateString()
        ));
    }
}
