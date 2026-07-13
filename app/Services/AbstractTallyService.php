<?php

namespace App\Services;

use App\Exceptions\TallyException;
use App\Models\TallySyncHistory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

abstract class AbstractTallyService
{
    public function resolveUrl(?string $provided = null): string
    {
        return rtrim($provided ?? session('tally_url', config('tally.default_url')), '/');
    }

    public function currentCompany(): ?string
    {
        return session('tally_company_name');
    }

    public function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function requireCompany(): string
    {
        $company = $this->currentCompany();
        if (! $company) {
            throw new TallyException('No Tally company selected. Connect to Tally and select a company first.');
        }

        return $company;
    }

    protected function postToTally(string $xml, string $context): array
    {
        $tallyUrl = $this->resolveUrl();

        Log::info("========== TALLY {$context} START ==========", ['url' => $tallyUrl]);
        Log::debug("Tally outgoing XML [{$context}]", ['xml' => $xml]);

        $response = Http::timeout(60)
            ->accept('application/xml')
            ->withHeaders(['Content-Type' => 'application/xml'])
            ->withBody($xml, 'application/xml')
            ->post($tallyUrl);

        Log::info("Tally HTTP response [{$context}]", ['status' => $response->status()]);
        Log::debug("Tally raw response [{$context}]", ['body' => $response->body()]);

        if (! $response->successful()) {
            throw new TallyException('Tally server returned HTTP '.$response->status());
        }

        $rawBody = $response->body();
        $xmlResponse = $this->parseTallyXml($rawBody);
        if ($xmlResponse === false) {
            throw new TallyException('Invalid XML received from Tally.');
        }

        $status = (string) ($xmlResponse->HEADER->STATUS ?? '');
        if ($status === '0') {
            throw new TallyException($this->readTallyText($xmlResponse, 'LINEERROR') ?: 'Unknown Tally error');
        }

        return [
            'status' => $status,
            'altered' => $this->readTallyStat($xmlResponse, 'ALTERED'),
            'created' => $this->readTallyStat($xmlResponse, 'CREATED'),
            'errors' => $this->readTallyStat($xmlResponse, 'ERRORS'),
            'raw' => $rawBody,
            'xml' => $xmlResponse,
            'tally_url' => $tallyUrl,
        ];
    }

    protected function parseTallyXml(string $body): SimpleXMLElement|false
    {
        $cleaned = $this->sanitizeTallyXml($body);
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($cleaned);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml;
    }

    protected function sanitizeTallyXml(string $body): string
    {
        // Tally embeds illegal XML 1.0 control chars (e.g. &#4; before "Primary").
        $body = preg_replace('/&#x0*(?:[0-8BbEeCcFf]|1[0-9a-fA-F]|[2-9a-fA-F][0-9a-fA-F]+);/u', '', $body) ?? $body;
        $body = preg_replace('/&#0*(?:[0-8]|1[0-9]|2[0-9]|3[01]);/u', '', $body) ?? $body;
        $body = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $body) ?? $body;

        return $body;
    }

    protected function recordHistory(array $data): TallySyncHistory
    {
        return TallySyncHistory::create($data);
    }

    protected function updateHistoryMeta(int $historyId, array $meta): void
    {
        TallySyncHistory::whereKey($historyId)->update(['meta' => $meta]);
    }

    protected function readTallyStat(SimpleXMLElement $xml, string $field): int
    {
        foreach ([$xml->BODY->DATA ?? null, $xml] as $node) {
            if ($node === null) {
                continue;
            }

            if (isset($node->{$field}) && (string) $node->{$field} !== '') {
                return (int) $node->{$field};
            }
        }

        return 0;
    }

    protected function readTallyText(SimpleXMLElement $xml, string $field): string
    {
        foreach ([$xml->BODY->DATA ?? null, $xml] as $node) {
            if ($node === null) {
                continue;
            }

            $value = trim((string) ($node->{$field} ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    protected function extractTallyImportErrors(SimpleXMLElement $xml): array
    {
        $messages = [];

        foreach (['LINEERROR', 'REMOTEERROR', 'ERROR', 'EXCEPTION', 'IMPORTERROR'] as $field) {
            $value = $this->readTallyText($xml, $field);
            if ($value !== '') {
                $messages[] = $value;
            }
        }

        foreach (['//LINEERROR', '//REMOTEERROR', '//ERROR', '//EXCEPTION', '//IMPORTEXCEPTIONS//LINEERROR'] as $xpath) {
            foreach ($xml->xpath($xpath) ?: [] as $node) {
                $text = trim((string) $node);
                if ($text !== '' && ! in_array($text, $messages, true)) {
                    $messages[] = $text;
                }
            }
        }

        return array_values($messages);
    }

    protected function buildImportFailureMessage(SimpleXMLElement $xml, array $result): string
    {
        $details = $this->extractTallyImportErrors($xml);
        if ($details !== []) {
            return implode(' | ', $details);
        }

        return sprintf(
            'Tally import failed (created=%d, altered=%d, errors=%d). If tally.imp shows blank Date/Voucher Number, Tally Educational Mode blocked the date — use the 1st, 2nd, or last day of the month. Otherwise check Gateway of Tally → Import → Exceptions.',
            $result['created'],
            $result['altered'],
            $result['errors']
        );
    }
}
