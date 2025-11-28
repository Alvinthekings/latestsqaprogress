<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PIGGY Bank</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #fef7f0 0%, #fde8e8 100%);
            color: #1f2937;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Toggle Button */
        .toggle-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            color: white;
            font-size: 18px;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(255, 107, 157, 0.3);
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(255, 107, 157, 0.4);
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: white;
            color: #374151;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 24px;
            border-bottom: 1px solid #f3f4f6;
        }

        .admin-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-brand i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .brand-info h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 2px;
            color: #111827;
        }

        .brand-info span {
            font-size: 12px;
            color: #6b7280;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 6px;
            padding: 0 16px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #6b7280;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 12px;
            font-weight: 500;
        }

        .nav-link:hover {
            background: linear-gradient(135deg, #fef2f2, #fce7e7);
            color: #ff6b9d;
            transform: translateX(4px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            color: white;
            box-shadow: 0 4px 12px rgba(255, 107, 157, 0.3);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        /* Main Content */
        .main-content {
            margin-left: 240px;
            min-height: 100vh;
        }

        /* Header */
        .admin-header {
            background: transparent;
            padding: 32px 40px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left h1 {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
        }

        .header-left .breadcrumb {
            font-size: 16px;
            color: #6b7280;
            margin-top: 4px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            padding: 12px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .admin-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        /* Main Balance Card */
        .balance-section {
            padding: 0 40px 24px;
        }

        .balance-card {
            background: white;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }

        .balance-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }

        .balance-title {
            font-size: 16px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .balance-stats {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 32px;
        }

        .balance-item h3 {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .balance-item .amount {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            padding: 0 40px 32px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            border: 1px solid #f3f4f6;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .stat-icon.users { background: linear-gradient(135deg, #ff6b9d, #ff8a9b); }
        .stat-icon.accounts { background: linear-gradient(135deg, #ff6b9d, #ff8a9b); }
        .stat-icon.transactions { background: linear-gradient(135deg, #ff6b9d, #ff8a9b); }
        .stat-icon.balance { background: linear-gradient(135deg, #ff6b9d, #ff8a9b); }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            padding: 0 40px 40px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid #f3f4f6;
        }

        .card-header {
            padding: 24px 28px 20px;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }

        .card-body {
            padding: 28px;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }

        th {
            font-weight: 600;
            color: #374151;
            background: #f8fafc;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar-small {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: 600;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-active { background: #ecfdf5; color: #047857; border: 1px solid #d1fae5; }
        .status-pending { background: #fffbeb; color: #d97706; border: 1px solid #fed7aa; }
        .status-suspended { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(255, 107, 157, 0.3);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #ff5b8a, #ff7a8b);
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(255, 107, 157, 0.4);
        }

        .btn-outline {
            background: white;
            color: #6b7280;
            border: 1px solid #e5e7eb;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .btn-outline:hover {
            background: #f9fafb;
            border-color: #ff6b9d;
            color: #ff6b9d;
        }

        /* Quick actions */
        .quick-actions {
            display: grid;
            gap: 16px;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            border-radius: 16px;
            background: linear-gradient(135deg, #fef7f0, #fde8e8);
            text-decoration: none;
            color: #374151;
            transition: all 0.3s;
            border: 1px solid #fef2f2;
        }

        .quick-action:hover {
            background: linear-gradient(135deg, #fef2f2, #fce7e7);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 157, 0.15);
        }

        .quick-action i {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ff6b9d, #ff8a9b);
            color: white;
            font-size: 18px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .toggle-btn {
                display: flex;
            }
            
            .sidebar {
                transform: translateX(-100%);
                z-index: 1001;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content-grid, .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .balance-stats {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .admin-header {
                padding: 20px 20px 20px 70px;
            }
            
            .balance-section {
                padding: 0 20px 24px;
            }
            
            .stats-grid {
                padding: 0 20px 32px;
            }
            
            .content-grid {
                padding: 0 20px 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Toggle Button -->
    <button class="toggle-btn" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="admin-brand">
                <i class="fas fa-shield-alt"></i>
                <div class="brand-info">
                    <h3>PIGGY Admin</h3>
                    <span>Control Panel</span>
                </div>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <div class="nav-item">
                <a href="{{ route('admin.dashboard') }}" class="nav-link active">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </a>
            </div>
            <div class="nav-item">
                <a href="{{ route('admin.users') }}" class="nav-link">
                    <i class="fas fa-users"></i>
                    Users
                </a>
            </div>
            <div class="nav-item">
                <a href="{{ route('admin.accounts') }}" class="nav-link">
                    <i class="fas fa-credit-card"></i>
                    Accounts
                </a>
            </div>
            <div class="nav-item">
                <a href="{{ route('admin.transactions') }}" class="nav-link">
                    <i class="fas fa-exchange-alt"></i>
                    Transactions
                </a>
            </div>
            <div class="nav-item">
                <a href="{{ route('admin.reports') }}" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    Reports
                </a>
            </div>
            <div class="nav-item">
                <a href="{{ route('admin.pending.registrations') }}" class="nav-link">
                    <i class="fas fa-user-clock"></i>
                    Pending Registrations
                </a>
            </div>
            <div class="nav-item" style="margin-top: 20px; border-top: 1px solid #334155; padding-top: 20px;">
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="nav-link" style="background: none; border: none; width: 100%; text-align: left; color: #cbd5e1;">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </button>
                </form>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="admin-header">
            <div class="header-left">
                <h1>Dashboard Overview</h1>
                <div class="breadcrumb">
                    Welcome back, {{ auth()->user()->name }}
                </div>
            </div>
            <div class="header-right">
                <div class="admin-user">
                    <div class="admin-avatar">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div>
                        <div style="font-size: 14px; font-weight: 500;">{{ auth()->user()->name }}</div>
                        <div style="font-size: 12px; color: #64748b;">{{ auth()->user()->formatted_admin_role }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PIGGY Balance Section -->
        <div class="balance-section">
            <div class="balance-card">
                <div class="balance-header">
                    <h2 class="balance-title">PIGGY BALANCE</h2>
                </div>
                <div class="balance-stats">
                    <div class="balance-item">
                        <h3>Total Balance</h3>
                        <div class="amount">₱ {{ number_format($stats['total_balance'], 2) }}</div>
                    </div>
                    <div class="balance-item">
                        <h3>Average Account Balance</h3>
                        <div class="amount">₱ {{ number_format($stats['total_balance'] / max($stats['total_accounts'], 1), 2) }}</div>
                    </div>
                    <div class="balance-item">
                        <h3>Active Accounts</h3>
                        <div class="amount">{{ number_format($stats['active_accounts']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value">{{ number_format($stats['total_users']) }}</div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value">{{ number_format($stats['total_accounts']) }}</div>
                        <div class="stat-label">Bank Accounts</div>
                    </div>
                    <div class="stat-icon accounts">
                        <i class="fas fa-credit-card"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value">{{ number_format($stats['total_transactions']) }}</div>
                        <div class="stat-label">Total Transactions</div>
                    </div>
                    <div class="stat-icon transactions">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">QUICK ACTIONS</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="{{ route('admin.users') }}" class="quick-action">
                            <i class="fas fa-credit-card"></i>
                            <div>
                                <div style="font-weight: 600; font-size: 16px;">QUICK PAY</div>
                                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">Transfer funds instantly</div>
                            </div>
                            <i class="fas fa-arrow-right" style="margin-left: auto; color: #ff6b9d;"></i>
                        </a>
                        
                        <a href="{{ route('admin.accounts') }}" class="quick-action">
                            <i class="fas fa-exchange-alt"></i>
                            <div>
                                <div style="font-weight: 600; font-size: 16px;">QUICK TRANSFER</div>
                                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">Move money between accounts</div>
                            </div>
                            <i class="fas fa-arrow-right" style="margin-left: auto; color: #ff6b9d;"></i>
                        </a>
                        
                        <a href="{{ route('admin.transactions') }}" class="quick-action">
                            <i class="fas fa-plus"></i>
                            <div>
                                <div style="font-weight: 600; font-size: 16px;">QUICK LOAD</div>
                                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">Add funds to account</div>
                            </div>
                            <i class="fas fa-arrow-right" style="margin-left: auto; color: #ff6b9d;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">RECENT ACTIVITIES</h3>
                    <a href="{{ route('admin.transactions') }}" class="btn btn-outline" style="font-size: 14px;">
                        View
                    </a>
                </div>
                <div class="card-body">
                    <div style="display: grid; gap: 16px;">
                        @foreach($recent_transactions->take(3) as $transaction)
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                            <div>
                                <div style="font-weight: 600; font-size: 14px; color: #111827;">
                                    {{ $transaction->created_at->format('F j, Y') }}
                                </div>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                                    {{ ucfirst($transaction->type) }} - {{ $transaction->account->user->name }}
                                </div>
                            </div>
                            <div style="font-weight: 700; font-size: 16px; color: {{ $transaction->isDebit() ? '#ef4444' : '#10b981' }};">
                                {{ $transaction->isDebit() ? '-' : '+' }}₱{{ number_format($transaction->amount, 2) }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Content Grid -->
        <div class="content-grid">
            <!-- Transaction Graph -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">TRANSACTION TREND</h3>
                    <a href="{{ route('admin.reports') }}" class="btn btn-outline" style="font-size: 14px;">
                        View
                    </a>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="transactionChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- AUTO PAY Section -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">AUTO PAY / m</h3>
                    <a href="{{ route('admin.users') }}" class="btn btn-outline" style="font-size: 14px;">
                        View
                    </a>
                </div>
                <div class="card-body">
                    <div style="display: grid; gap: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 12px;">
                            <div>
                                <div style="font-weight: 600; font-size: 16px; color: #111827;">NETFLIX</div>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">Monthly subscription</div>
                            </div>
                            <div style="font-weight: 700; font-size: 16px; color: #111827;">
                                ₱ 20.00
                            </div>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: linear-gradient(135deg, #fef7f0, #fde8e8); border-radius: 12px;">
                            <div>
                                <div style="font-weight: 600; font-size: 16px; color: #111827;">Youtube</div>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">Premium subscription</div>
                            </div>
                            <div style="font-weight: 700; font-size: 16px; color: #111827;">
                                ₱ 11.00
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Transaction Chart
        const transactionCtx = document.getElementById('transactionChart').getContext('2d');
        
        // Prepare data from Laravel
        const monthlyData = @json($monthly_transactions);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        // Extract data for chart
        const transactionCounts = months.map((month, index) => {
            const monthNum = index + 1;
            return monthlyData[monthNum] ? monthlyData[monthNum].count : 0;
        });
        
        const transactionAmounts = months.map((month, index) => {
            const monthNum = index + 1;
            return monthlyData[monthNum] ? parseFloat(monthlyData[monthNum].total_amount) : 0;
        });
        
        new Chart(transactionCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Transaction Count',
                    data: transactionCounts,
                    borderColor: '#ff6b9d',
                    backgroundColor: 'rgba(255, 107, 157, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y',
                }, {
                    label: 'Transaction Volume (₱)',
                    data: transactionAmounts,
                    borderColor: '#ff8a9b',
                    backgroundColor: 'rgba(255, 138, 155, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12,
                                family: "'Inter', sans-serif"
                            }
                        }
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
                        },
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    if (context.datasetIndex === 1) {
                                        label += '₱' + context.parsed.y.toLocaleString('en-US', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    } else {
                                        label += context.parsed.y.toLocaleString();
                                    }
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Transaction Count',
                            font: {
                                size: 12,
                                family: "'Inter', sans-serif"
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Amount (₱)',
                            font: {
                                size: 12,
                                family: "'Inter', sans-serif"
                            }
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>

    <!-- Toggle Functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            function toggleSidebar() {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
                
                // Change icon
                const icon = toggleBtn.querySelector('i');
                if (sidebar.classList.contains('active')) {
                    icon.className = 'fas fa-times';
                } else {
                    icon.className = 'fas fa-bars';
                }
            }
            
            function closeSidebar() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                toggleBtn.querySelector('i').className = 'fas fa-bars';
            }
            
            // Toggle sidebar on button click
            if (toggleBtn) {
                toggleBtn.addEventListener('click', toggleSidebar);
            }
            
            // Close sidebar when clicking overlay
            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }
            
            // Close sidebar when clicking a nav link on mobile
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        closeSidebar();
                    }
                });
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    closeSidebar();
                }
            });
            
            // Handle escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeSidebar();
                }
            });
        });
    </script>
</body>
</html>