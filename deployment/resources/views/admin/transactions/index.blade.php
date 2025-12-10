@extends('admin.layout')

@section('title', 'Transaction Management')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Transaction Management</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / Transactions
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('admin.transactions.export') }}" class="btn btn-outline">
            <i class="fas fa-download"></i>
            Export
        </a>
    </div>
</div>

<div class="content-padding">
    <!-- Filters -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.transactions') }}" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Transaction ID, account number, or description...">
                    </div>
                    <div class="filter-group">
                        <label>Type</label>
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="deposit" {{ request('type') == 'deposit' ? 'selected' : '' }}>Deposit</option>
                            <option value="withdrawal" {{ request('type') == 'withdrawal' ? 'selected' : '' }}>Withdrawal</option>
                            <option value="transfer" {{ request('type') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                            <option value="payment" {{ request('type') == 'payment' ? 'selected' : '' }}>Payment</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <div class="filter-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                Filter
                            </button>
                            <a href="{{ route('admin.transactions') }}" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistics Summary -->
    @if(request()->hasAny(['type', 'status', 'date_from', 'date_to', 'min_amount', 'max_amount', 'search']))
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-body">
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                <div>
                    <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Filtered Results</div>
                    <div style="font-size: 24px; font-weight: 700; color: #111827;">{{ number_format($stats['total_count']) }}</div>
                </div>
                <div>
                    <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Total Amount</div>
                    <div style="font-size: 24px; font-weight: 700; color: #111827;">₱{{ number_format($stats['total_amount'], 2) }}</div>
                </div>
                <div>
                    <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Average Amount</div>
                    <div style="font-size: 24px; font-weight: 700; color: #111827;">₱{{ number_format($stats['avg_amount'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Transactions List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Transactions 
                <span class="text-muted">({{ $transactions->total() }} total)</span>
            </h3>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($transactions->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $transaction)
                            <tr>
                                <td>
                                    <span style="font-family: monospace; font-size: 12px; font-weight: 600;">
                                        {{ $transaction->transaction_id }}
                                    </span>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 600; font-family: monospace; font-size: 13px;">
                                            {{ $transaction->account->account_number }}
                                        </div>
                                        <div class="text-muted">{{ $transaction->account->user->name }}</div>
                                    </div>
                                </td>
                                <td>
                                    <span style="text-transform: capitalize; font-weight: 500;">
                                        {{ str_replace('_', ' ', $transaction->type) }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: {{ $transaction->isDebit() ? '#ef4444' : '#10b981' }};">
                                        {{ $transaction->isDebit() ? '-' : '+' }}₱{{ number_format($transaction->amount, 2) }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 500;">₱{{ number_format($transaction->balance_after, 2) }}</span>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 500;">{{ $transaction->description }}</div>
                                        @if($transaction->reference_number)
                                            <div class="text-muted">Ref: {{ $transaction->reference_number }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $transaction->status }}">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="date-info">
                                        <div>{{ $transaction->created_at->format('M j, Y') }}</div>
                                        <div class="text-muted">{{ $transaction->created_at->format('g:i A') }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('admin.transactions.show', $transaction) }}" class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                            View
                                        </a>
                                        @if($transaction->status === 'pending')
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline dropdown-toggle">
                                                    <i class="fas fa-cog"></i>
                                                    Actions
                                                </button>
                                                <div class="dropdown-menu">
                                                    <a href="#" class="dropdown-item" onclick="approveTransaction({{ $transaction->id }})">
                                                        <i class="fas fa-check"></i>
                                                        Approve
                                                    </a>
                                                    <a href="#" class="dropdown-item" onclick="rejectTransaction({{ $transaction->id }})">
                                                        <i class="fas fa-times"></i>
                                                        Reject
                                                    </a>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="pagination-wrapper">
                    {{ $transactions->appends(request()->query())->links() }}
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No Transactions Found</h3>
                    <p>No transactions match your current filters.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Approve Transaction Modal -->
<div id="approveModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Approve Transaction</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="approveForm" method="POST">
            @csrf
            <div class="modal-body">
                <p>Are you sure you want to approve this transaction?</p>
                
                <div class="form-group">
                    <label for="approve_notes">Admin Notes (Optional)</label>
                    <textarea id="approve_notes" name="notes" rows="3" placeholder="Add any notes about this approval..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i>
                    Approve Transaction
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Transaction Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reject Transaction</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="rejectForm" method="POST">
            @csrf
            <div class="modal-body">
                <p>Are you sure you want to reject this transaction?</p>
                
                <div class="form-group">
                    <label for="reject_reason">Reason for Rejection</label>
                    <textarea id="reject_reason" name="reason" rows="3" placeholder="Enter reason for rejecting this transaction..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-times"></i>
                    Reject Transaction
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
function approveTransaction(transactionId) {
    const modal = document.getElementById('approveModal');
    const form = document.getElementById('approveForm');
    form.action = `/admin/transactions/${transactionId}/approve`;
    modal.style.display = 'flex';
}

function rejectTransaction(transactionId) {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.action = `/admin/transactions/${transactionId}/reject`;
    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('approveModal').style.display = 'none';
    document.getElementById('rejectModal').style.display = 'none';
}

// Close modals when clicking outside
window.onclick = function(event) {
    const approveModal = document.getElementById('approveModal');
    const rejectModal = document.getElementById('rejectModal');
    
    if (event.target === approveModal) {
        approveModal.style.display = 'none';
    }
    if (event.target === rejectModal) {
        rejectModal.style.display = 'none';
    }
}
</script>
@endsection