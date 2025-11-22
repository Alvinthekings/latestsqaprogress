@extends('admin.layout')

@section('title', 'Account Details')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Account Details</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / 
            <a href="{{ route('admin.accounts') }}">Accounts</a> / 
            {{ $account->account_number }}
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('admin.accounts') }}" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Accounts
        </a>
    </div>
</div>

<div class="content-padding">
    <div class="grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
        <!-- Account Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Account Information</h3>
                <div class="card-actions">
                    @if($account->status === 'active')
                        <button class="btn btn-outline" onclick="freezeAccount({{ $account->id }})">
                            <i class="fas fa-lock"></i>
                            Freeze Account
                        </button>
                    @elseif($account->status === 'frozen')
                        <button class="btn btn-outline" onclick="unfreezeAccount({{ $account->id }})">
                            <i class="fas fa-unlock"></i>
                            Unfreeze Account
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="account-details" style="display: grid; gap: 20px;">
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Account Number</span>
                        <span style="font-family: monospace; font-weight: 600;">{{ $account->account_number }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Account Type</span>
                        <span style="text-transform: capitalize; font-weight: 500;">{{ str_replace('_', ' ', $account->account_type) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Current Balance</span>
                        <span style="font-weight: 700; font-size: 18px; color: #059669;">₱{{ number_format($account->balance, 2) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Available Balance</span>
                        <span style="font-weight: 600; color: #059669;">₱{{ number_format($account->available_balance, 2) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Status</span>
                        <span class="status-badge status-{{ $account->status }}">{{ ucfirst($account->status) }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Branch Code</span>
                        <span style="font-family: monospace; font-weight: 500;">{{ $account->branch_code }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280; font-weight: 500;">Created</span>
                        <span style="font-weight: 500;">{{ $account->created_at->format('M j, Y g:i A') }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 12px 0;">
                        <span style="color: #6b7280; font-weight: 500;">Last Updated</span>
                        <span style="font-weight: 500;">{{ $account->updated_at->format('M j, Y g:i A') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Account Holder Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Account Holder</h3>
                <div class="card-actions">
                    <a href="{{ route('admin.users.show', $account->user) }}" class="btn btn-outline">
                        <i class="fas fa-user"></i>
                        View Profile
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="user-profile" style="text-align: center; margin-bottom: 24px;">
                    <div class="user-avatar-large" style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; color: white; font-size: 32px; font-weight: 600; margin: 0 auto 16px;">
                        {{ substr($account->user->name, 0, 1) }}
                    </div>
                    <h3 style="margin-bottom: 8px;">{{ $account->user->name }}</h3>
                    <div style="display: flex; gap: 12px; justify-content: center; align-items: center; margin-bottom: 16px;">
                        <span class="status-badge status-{{ $account->user->status }}">
                            {{ ucfirst($account->user->status) }}
                        </span>
                        @if($account->user->isAdmin())
                            <span class="admin-badge">Admin</span>
                        @endif
                    </div>
                </div>

                <div class="user-details" style="display: grid; gap: 16px;">
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280;">Email</span>
                        <span style="font-weight: 500;">{{ $account->user->email }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280;">Phone</span>
                        <span style="font-weight: 500;">{{ $account->user->phone }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280;">Username</span>
                        <span style="font-weight: 500;">{{ $account->user->username }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                        <span style="color: #6b7280;">City</span>
                        <span style="font-weight: 500;">{{ $account->user->city }}</span>
                    </div>
                    
                    <div class="detail-row" style="display: flex; justify-content: space-between; padding: 8px 0;">
                        <span style="color: #6b7280;">Member Since</span>
                        <span style="font-weight: 500;">{{ $account->user->created_at->format('M j, Y') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="card" style="margin-top: 32px;">
        <div class="card-header">
            <h3 class="card-title">Recent Transactions</h3>
            <a href="{{ route('admin.transactions') }}?account={{ $account->account_number }}" class="btn btn-outline">
                <i class="fas fa-arrow-right"></i>
                View All
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($transactions->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $transaction)
                            <tr>
                                <td>
                                    <span style="font-family: monospace; font-size: 12px;">
                                        {{ $transaction->transaction_id }}
                                    </span>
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
                                    <span>{{ $transaction->description }}</span>
                                    @if($transaction->reference_number)
                                        <div class="text-muted">Ref: {{ $transaction->reference_number }}</div>
                                    @endif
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
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No Transactions</h3>
                    <p>This account has no transaction history yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Freeze Account Modal -->
<div id="freezeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Freeze Account</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="freezeForm" method="POST">
            @csrf
            <div class="modal-body">
                <p>Are you sure you want to freeze account <strong>{{ $account->account_number }}</strong>?</p>
                <p>The account holder will not be able to perform any transactions.</p>
                
                <div class="form-group">
                    <label for="freeze_reason">Reason for Freezing</label>
                    <textarea id="freeze_reason" name="reason" rows="3" placeholder="Enter reason for freezing this account..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-lock"></i>
                    Freeze Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Unfreeze Account Modal -->
<div id="unfreezeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Unfreeze Account</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="unfreezeForm" method="POST">
            @csrf
            <div class="modal-body">
                <p>Are you sure you want to unfreeze account <strong>{{ $account->account_number }}</strong>?</p>
                <p>The account holder will be able to perform transactions again.</p>
                
                <div class="form-group">
                    <label for="unfreeze_reason">Reason for Unfreezing</label>
                    <textarea id="unfreeze_reason" name="reason" rows="3" placeholder="Enter reason for unfreezing this account..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-unlock"></i>
                    Unfreeze Account
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
function freezeAccount(accountId) {
    const modal = document.getElementById('freezeModal');
    const form = document.getElementById('freezeForm');
    form.action = `/admin/accounts/${accountId}/freeze`;
    modal.style.display = 'flex';
}

function unfreezeAccount(accountId) {
    const modal = document.getElementById('unfreezeModal');
    const form = document.getElementById('unfreezeForm');
    form.action = `/admin/accounts/${accountId}/unfreeze`;
    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('freezeModal').style.display = 'none';
    document.getElementById('unfreezeModal').style.display = 'none';
}

// Close modals when clicking outside
window.onclick = function(event) {
    const freezeModal = document.getElementById('freezeModal');
    const unfreezeModal = document.getElementById('unfreezeModal');
    
    if (event.target === freezeModal) {
        freezeModal.style.display = 'none';
    }
    if (event.target === unfreezeModal) {
        unfreezeModal.style.display = 'none';
    }
}
</script>
@endsection