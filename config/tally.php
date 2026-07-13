<?php

return [
    'default_url' => env('TALLY_URL', 'http://127.0.0.1:9000'),
    'financial_year' => env('TALLY_FINANCIAL_YEAR', '2026-27'),
    'company_state' => env('TALLY_COMPANY_STATE', ''),
    'ledger_parent' => env('TALLY_LEDGER_PARENT', 'Sundry Debtors'),
    'payment_ledgers' => [
        'cash' => env('TALLY_CASH_LEDGER', 'Cash'),
        'bank' => env('TALLY_BANK_LEDGER', 'Bank Account'),
    ],
    'receipt_voucher_type' => env('TALLY_RECEIPT_VOUCHER_TYPE', 'Receipt'),
    'bill_type' => env('TALLY_BILL_TYPE', 'On Account'),
    'educational_mode' => env('TALLY_EDUCATIONAL_MODE', true),
];
