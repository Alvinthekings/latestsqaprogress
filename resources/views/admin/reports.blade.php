@extends('admin.layout')

@section('title', 'System Reports')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>System Reports</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / Reports
        </div>
    </div>
    <div class="header-right">
        <button class="btn btn-primary" onclick="generateReport()">
            <i class="fas fa-file-alt"></i>
            Generate Report
        </button>
    </div>
</div>

<div class="content-padding">
    <!-- Report Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 24px; margin-bottom: 32px;">
        <div class="card">
            <div class="card-body" style="text-align: center;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i class="fas fa-users" style="font-size: 24px; color: white;"></i>
                </div>
                <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;">{{ number_format($stats['total_users']) }}</h3>
                <p style="color: #6b7280;">Total Users</p>
                <div style="margin-top: 12px;">
                    <span style="color: #059669; font-size: 14px; font-weight: 500;">
                        +{{ number_format($stats['new_users_this_month']) }} this month
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="text-align: center;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i class="fas fa-credit-card" style="font-size: 24px; color: white;"></i>
                </div>
                <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;">{{ number_format($stats['total_accounts']) }}</h3>
                <p style="color: #6b7280;">Total Accounts</p>
                <div style="margin-top: 12px;">
                    <span style="color: #059669; font-size: 14px; font-weight: 500;">
                        {{ number_format($stats['active_accounts']) }} active
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="text-align: center;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i class="fas fa-exchange-alt" style="font-size: 24px; color: white;"></i>
                </div>
                <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;">{{ number_format($stats['total_transactions']) }}</h3>
                <p style="color: #6b7280;">Total Transactions</p>
                <div style="margin-top: 12px;">
                    <span style="color: #059669; font-size: 14px; font-weight: 500;">
                        {{ number_format($stats['transactions_today']) }} today
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="text-align: center;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i class="fas fa-money-bill-wave" style="font-size: 24px; color: white;"></i>
                </div>
                <h3 style="font-size: 24px; font-weight: 700; margin-bottom: 8px;">₱{{ number_format($stats['total_balance'], 2) }}</h3>
                <p style="color: #6b7280;">System Balance</p>
                <div style="margin-top: 12px;">
                    <span style="color: #6b7280; font-size: 14px;">
                        Avg: ₱{{ number_format($stats['average_balance'], 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px;">
        <!-- Transaction Trends -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Transaction Trends (Last 30 Days)</h3>
                <div class="card-actions">
                    <select onchange="updateChart(this.value)" style="padding: 6px 12px; border: 1px solid #e5e7eb; border-radius: 6px;">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <canvas id="trendChart" style="max-height: 300px;"></canvas>
            </div>
        </div>

        <!-- Top Performing Accounts -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Top Accounts by Balance</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <div style="padding: 24px;">
                    @foreach($topAccounts as $index => $account)
                    <div style="display: flex; align-items: center; gap: 16px; padding: 16px 0; {{ $index < count($topAccounts) - 1 ? 'border-bottom: 1px solid #f3f4f6;' : '' }}">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px;">
                            {{ $index + 1 }}
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 14px;">{{ $account->user->name }}</div>
                            <div style="font-size: 12px; color: #6b7280; font-family: monospace;">{{ $account->account_number }}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 600; color: #059669;">₱{{ number_format($account->balance, 2) }}</div>
                            <div style="font-size: 12px; color: #6b7280;">{{ ucfirst($account->account_type) }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Reports Section -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-top: 32px;">
        <!-- User Growth -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">User Growth Statistics</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">New Users Today</span>
                        <span style="font-weight: 700; color: #ff6b9d;">{{ number_format($stats['users_today']) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">New Users This Week</span>
                        <span style="font-weight: 700; color: #ff6b9d;">{{ number_format($stats['users_this_week']) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">New Users This Month</span>
                        <span style="font-weight: 700; color: #ff6b9d;">{{ number_format($stats['new_users_this_month']) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">Active Users</span>
                        <span style="font-weight: 700; color: #059669;">{{ number_format($stats['active_users']) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction Summary -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Transaction Summary</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">Total Deposits</span>
                        <span style="font-weight: 700; color: #059669;">₱{{ number_format($stats['total_deposits'], 2) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">Total Withdrawals</span>
                        <span style="font-weight: 700; color: #ef4444;">₱{{ number_format($stats['total_withdrawals'], 2) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">Total Transfers</span>
                        <span style="font-weight: 700; color: #6366f1;">₱{{ number_format($stats['total_transfers'], 2) }}</span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 8px;">
                        <span style="font-weight: 500;">Pending Transactions</span>
                        <span style="font-weight: 700; color: #f59e0b;">{{ number_format($stats['pending_transactions']) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Report Modal -->
<div id="reportModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Generate System Report</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="GET" action="{{ route('admin.export') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label>Report Type</label>
                    <select name="type" required>
                        <option value="">Select Report Type</option>
                        <option value="users">User Report</option>
                        <option value="accounts">Account Report</option>
                        <option value="transactions">Transaction Report</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Format</label>
                    <select name="format" required>
                        <option value="csv">CSV File</option>
                    </select>
                </div>
                
                <p style="color: #6b7280; font-size: 14px; margin-top: 16px;">
                    This will download a CSV file containing all the selected data.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-download"></i>
                    Generate & Download
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Transaction Trend Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');

// Generate last 30 days data
const last30Days = [];
const transactionData = [];
const today = new Date();

for (let i = 29; i >= 0; i--) {
    const date = new Date(today);
    date.setDate(date.getDate() - i);
    last30Days.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    // Simulate data - in real app, this would come from the controller
    transactionData.push(Math.floor(Math.random() * 50) + 10);
}

new Chart(trendCtx, {
    type: 'bar',
    data: {
        labels: last30Days,
        datasets: [{
            label: 'Transactions',
            data: transactionData,
            backgroundColor: 'rgba(255, 107, 157, 0.8)',
            borderColor: '#ff6b9d',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleFont: {
                    size: 14,
                    family: "'Inter', sans-serif"
                },
                bodyFont: {
                    size: 13,
                    family: "'Inter', sans-serif"
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    font: {
                        size: 11,
                        family: "'Inter', sans-serif"
                    }
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    maxRotation: 45,
                    minRotation: 45,
                    font: {
                        size: 10,
                        family: "'Inter', sans-serif"
                    }
                }
            }
        }
    }
});

function generateReport() {
    document.getElementById('reportModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('reportModal').style.display = 'none';
}

function updateChart(period) {
    // This would update the chart based on the selected period
    console.log('Updating chart for period:', period);
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('reportModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>
@endsection