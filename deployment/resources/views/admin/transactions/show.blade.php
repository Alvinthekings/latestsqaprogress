@extends('admin.layout')

@section('title', 'Transaction Details')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Transaction Details</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / 
            <a href="{{ route('admin.transactions') }}">Transactions</a> / 
            {{ $transaction->transaction_id }}
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('admin.transactions') }}" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Transactions
        </a>
    </div>
</div>

<div class="content-padding">
    <div class="grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
        <!-- Transaction Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Transaction Information</h3>
                <div class="card-actions">
                    @if($transaction->status === 'pending')
                        <button class="btn btn-primary" onclick="approveTransaction({{ $transaction->id }})">
                            <i class="fas fa-check"></i>
                            Approve
                        </button>
                        <button class="btn btn-outline" onclick="rejectTransaction({{ $transaction->id }})">
                            <i class="fas fa-times"></i>
                            Reject
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="transaction-details" style="display: grid; gap: 20px;">
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Transaction ID</span>
                        <span style="font-family: monospace; font-weight: 600;">{{ $transaction->transaction_id }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Type</span>
                        <span style="text-transform: capitalize; font-weight: 500;">{{ str_replace('_', ' ', $transaction->type) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Amount</span>
                        <span style="font-weight: 700; font-size: 20px; color: {{ $transaction->isDebit() ? '#ef4444' : '#059669' }};">
                            {{ $transaction->isDebit() ? '-' : '+' }}₱{{ number_format($transaction->amount, 2) }}
                        </span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Balance Before</span>
                        <span style="font-weight: 600;">₱{{ number_format($transaction->balance_before, 2) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Balance After</span>
                        <span style="font-weight: 600;">₱{{ number_format($transaction->balance_after, 2) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Status</span>
                        <span class="status-badge status-{{ $transaction->status }}">{{ ucfirst($transaction->status) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Description</span>
                        <span style="font-weight: 500;">{{ $transaction->description }}</span>
                    </div>
                    
                    @if($transaction->reference_number)
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Reference Number</span>
                        <span style="font-family: monospace; font-weight: 500;">{{ $transaction->reference_number }}</span>
                    </div>
                    @endif
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Date & Time</span>
                        <span style="font-weight: 500;">{{ $transaction->created_at->format('M j, Y g:i A') }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0;">
                        <span style="color: #6b7280; font-weight: 500;">Processed</span>
                        <span style="font-weight: 500;">{{ $transaction->updated_at->format('M j, Y g:i A') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Account Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Associated Account</h3>
                <div class="card-actions">
                    <a href="{{ route('admin.accounts.show', $transaction->account) }}" class="btn btn-outline">
                        <i class="fas fa-credit-card"></i>
                        View Account
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="account-info" style="margin-bottom: 24px;">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <div style="font-family: monospace; font-size: 18px; font-weight: 700; margin-bottom: 8px;">
                            {{ $transaction->account->account_number }}
                        </div>
                        <div style="color: #6b7280;">
                            {{ ucfirst(str_replace('_', ' ', $transaction->account->account_type)) }} Account
                        </div>
                    </div>
                    
                    <div style="background: linear-gradient(135deg, #fef7f0, #fde8e8); padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <div style="text-align: center;">
                            <div style="color: #6b7280; font-size: 14px; margin-bottom: 4px;">Current Balance</div>
                            <div style="font-size: 24px; font-weight: 700; color: #059669;">
                                ₱{{ number_format($transaction->account->balance, 2) }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="account-holder">
                    <h4 style="margin-bottom: 16px; color: #374151;">Account Holder</h4>
                    
                    <div class="user-info" style="margin-bottom: 20px;">
                        <div class="user-avatar-small">
                            {{ substr($transaction->account->user->name, 0, 1) }}
                        </div>
                        <div>
                            <div class="user-name">{{ $transaction->account->user->name }}</div>
                            <div class="user-username">{{ $transaction->account->user->email }}</div>
                        </div>
                    </div>
                    
                    <div class="user-details" style="display: grid; gap: 12px;">
                        <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                            <span style="color: #6b7280;">Phone</span>
                            <span style="font-weight: 500;">{{ $transaction->account->user->phone }}</span>
                        </div>
                        
                        <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                            <span style="color: #6b7280;">Status</span>
                            <span class="status-badge status-{{ $transaction->account->user->status }}">
                                {{ ucfirst($transaction->account->user->status) }}
                            </span>
                        </div>
                        
                        <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0;">
                            <span style="color: #6b7280;">Member Since</span>
                            <span style="font-weight: 500;">{{ $transaction->account->user->created_at->format('M j, Y') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Timeline (if there are related transactions) -->
    <div class="card" style="margin-top: 32px;">
        <div class="card-header">
            <h3 class="card-title">Related Account Activity</h3>
            <a href="{{ route('admin.transactions') }}?account={{ $transaction->account->account_number }}" class="btn btn-outline">
                <i class="fas fa-arrow-right"></i>
                View All
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($relatedTransactions->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($relatedTransactions as $relatedTransaction)
                            <tr style="{{ $relatedTransaction->id === $transaction->id ? 'background: linear-gradient(135deg, #fef2f2, #fce7e7);' : '' }}">
                                <td>
                                    <span style="font-family: monospace; font-size: 12px; font-weight: {{ $relatedTransaction->id === $transaction->id ? '700' : '500' }};">
                                        {{ $relatedTransaction->transaction_id }}
                                        @if($relatedTransaction->id === $transaction->id)
                                            <span style="color: #ff6b9d; font-size: 10px;">CURRENT</span>
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <span style="text-transform: capitalize; font-weight: 500;">
                                        {{ str_replace('_', ' ', $relatedTransaction->type) }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: {{ $relatedTransaction->isDebit() ? '#ef4444' : '#10b981' }};">
                                        {{ $relatedTransaction->isDebit() ? '-' : '+' }}₱{{ number_format($relatedTransaction->amount, 2) }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 500;">₱{{ number_format($relatedTransaction->balance_after, 2) }}</span>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $relatedTransaction->status }}">
                                        {{ ucfirst($relatedTransaction->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="date-info">
                                        <div>{{ $relatedTransaction->created_at->format('M j, Y') }}</div>
                                        <div class="text-muted">{{ $relatedTransaction->created_at->format('g:i A') }}</div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No Related Transactions</h3>
                    <p>This account has no other transactions.</p>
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
                <p>Are you sure you want to approve transaction <strong>{{ $transaction->transaction_id }}</strong>?</p>
                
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
                <p>Are you sure you want to reject transaction <strong>{{ $transaction->transaction_id }}</strong>?</p>
                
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