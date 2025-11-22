<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $account = $user->account;
        
        if (!$account) {
            return redirect()->route('dashboard')->with('error', 'No account found.');
        }

        return view('reports.index', compact('user', 'account'));
    }

    public function accountStatement(Request $request)
    {
        $user = Auth::user();
        $account = $user->account;
        
        if (!$account) {
            return redirect()->route('dashboard')->with('error', 'No account found.');
        }

        $dateFrom = $request->get('date_from', now()->subMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        
        $transactions = Transaction::where('account_id', $account->id)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('reports.account-statement', compact('user', 'account', 'transactions', 'dateFrom', 'dateTo'));
    }

    public function financialAnalysis(Request $request)
    {
        $user = Auth::user();
        $account = $user->account;
        
        if (!$account) {
            return redirect()->route('dashboard')->with('error', 'No account found.');
        }

        $dateFrom = $request->get('date_from', now()->subYear()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        
        // Get transaction summary
        $summary = Transaction::where('account_id', $account->id)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount,
                AVG(amount) as average_amount
            ')
            ->groupBy('type')
            ->get();

        // Get monthly breakdown
        $monthlyData = Transaction::where('account_id', $account->id)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                type,
                SUM(amount) as total_amount
            ')
            ->groupBy('month', 'type')
            ->orderBy('month')
            ->get();

        return view('reports.financial-analysis', compact('user', 'account', 'summary', 'monthlyData', 'dateFrom', 'dateTo'));
    }
}
