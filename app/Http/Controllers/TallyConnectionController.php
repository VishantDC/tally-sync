<?php

namespace App\Http\Controllers;

use App\Exceptions\TallyException;
use App\Services\TallyPullService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TallyConnectionController extends Controller
{
    public function __construct(private TallyPullService $tally) {}

    public function connect(Request $request)
    {
        $data = $request->validate([
            'tally_url' => ['required', 'url'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);
        $tallyUrl = rtrim($data['tally_url'], '/');
        $manualCompany = trim((string) ($data['company_name'] ?? ''));

        try {
            $companies = $this->tally->fetchCompanies($tallyUrl);
            $activeCompany = $companies[0]['company_name']
                ?? ($manualCompany !== '' ? $manualCompany : session('tally_company_name'));

            if ($manualCompany !== '') {
                $exists = collect($companies)->contains(fn ($c) => ($c['company_name'] ?? null) === $manualCompany);
                if (! $exists) {
                    $companies[] = ['company_name' => $manualCompany];
                }
                $activeCompany = $manualCompany;
            }

            session([
                'tally_url' => $tallyUrl,
                'tally_companies' => $companies,
                'tally_company_name' => $activeCompany,
            ]);

            if (! $activeCompany) {
                return redirect()
                    ->route('dashboard')
                    ->with('status', 'Connected to Tally, but no company was found. Enter the company name below (same one used for push).');
            }

            return redirect()
                ->route('dashboard')
                ->with('status', 'Successfully connected to Tally. Active company: '.$activeCompany);
        } catch (TallyException $e) {
            return back()->withErrors(['tally_url' => $e->getMessage()])->withInput();
        } catch (\Throwable $e) {
            Log::error('Tally connection failed', [
                'message' => $e->getMessage(),
            ]);

            return back()->withErrors(['tally_url' => 'Unable to connect to Tally. '.$e->getMessage()])->withInput();
        }
    }

    public function selectCompany(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
        ]);

        $companyName = trim($data['company_name']);
        $companies = session('tally_companies', []);
        $exists = collect($companies)->contains(fn ($c) => ($c['company_name'] ?? null) === $companyName);
        if (! $exists) {
            $companies[] = ['company_name' => $companyName];
        }

        session([
            'tally_company_name' => $companyName,
            'tally_companies' => $companies,
        ]);

        return redirect()->route('dashboard')->with('status', 'Active company set to '.$companyName.'.');
    }
}
