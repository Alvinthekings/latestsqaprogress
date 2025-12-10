@extends('admin.layout')

@section('title', 'User Details')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>User Details</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / 
            <a href="{{ route('admin.users') }}">Users</a> / 
            {{ $user->name }}
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('admin.users') }}" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Users
        </a>
    </div>
</div>

<div class="content-padding">
    <div class="grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
        <!-- User Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">User Information</h3>
                <div class="card-actions">
                    @if($user->id != auth()->id())
                        <button class="btn btn-outline" onclick="toggleAdmin({{ $user->id }})">
                            @if($user->isAdmin())
                                <i class="fas fa-user-minus"></i>
                                Remove Admin
                            @else
                                <i class="fas fa-user-shield"></i>
                                Make Admin
                            @endif
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="user-profile" style="text-align: center; margin-bottom: 24px;">
                    <div class="user-avatar-large" style="width: 80px; height: 80px; border-radius: 50%; background: #ef4444; display: flex; align-items: center; justify-content: center; color: white; font-size: 32px; font-weight: 600; margin: 0 auto 16px;">
                        {{ substr($user->name, 0, 1) }}
                    </div>
                    <h3 style="margin-bottom: 8px;">{{ $user->name }}</h3>
                    <div style="display: flex; gap: 12px; justify-content: center; align-items: center; margin-bottom: 16px;">
                        <span class="status-badge status-{{ $user->status }}">
                            {{ $user->formatted_status }}
                        </span>
                        @if($user->isAdmin())
                            <span class="admin-badge">
                                <i class="fas fa-shield-alt"></i>
                                {{ $user->formatted_admin_role }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="info-grid" style="display: grid; gap: 16px;">
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Email:</span>
                        <span>{{ $user->email }}</span>
                    </div>
                    
                    @if($user->username)
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Username:</span>
                        <span>{{ $user->username }}</span>
                    </div>
                    @endif
                    
                    @if($user->phone)
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Phone:</span>
                        <span>{{ $user->phone }}</span>
                    </div>
                    @endif
                    
                    @if($user->date_of_birth)
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Date of Birth:</span>
                        <span>{{ Carbon\Carbon::parse($user->date_of_birth)->format('M j, Y') }}</span>
                    </div>
                    @endif
                    
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Joined:</span>
                        <span>{{ $user->created_at->format('M j, Y') }}</span>
                    </div>
                    
                    @if($user->last_login_at)
                    <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 500; color: #64748b;">Last Login:</span>
                        <span>{{ $user->last_login_at->format('M j, Y g:i A') }}</span>
                    </div>
                    @endif
                </div>

                @if($user->id != auth()->id())
                <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid #f1f5f9;">
                    <h4 style="margin-bottom: 16px; font-size: 16px; color: #374151;">User Actions</h4>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        @if($user->status == 'active')
                            <button class="btn btn-outline" onclick="updateUserStatus({{ $user->id }}, 'suspended')" style="color: #f59e0b; border-color: #f59e0b;">
                                <i class="fas fa-pause"></i>
                                Suspend User
                            </button>
                        @elseif($user->status == 'suspended')
                            <button class="btn btn-outline" onclick="updateUserStatus({{ $user->id }}, 'active')" style="color: #10b981; border-color: #10b981;">
                                <i class="fas fa-play"></i>
                                Reactivate User
                            </button>
                        @endif
                        
                        @if($user->status != 'banned')
                            <button class="btn btn-outline" onclick="updateUserStatus({{ $user->id }}, 'banned')" style="color: #ef4444; border-color: #ef4444;">
                                <i class="fas fa-ban"></i>
                                Ban User
                            </button>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Account Statistics -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Account Overview</h3>
            </div>
            <div class="card-body">
                <div class="stats-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                    <div class="stat-item" style="text-align: center; padding: 16px; background: #f8fafc; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: 600; color: #1e293b;">{{ $stats['total_accounts'] }}</div>
                        <div style="font-size: 12px; color: #64748b;">Accounts</div>
                    </div>
                    <div class="stat-item" style="text-align: center; padding: 16px; background: #f8fafc; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: 600; color: #1e293b;">₱{{ number_format($stats['total_balance'], 2) }}</div>
                        <div style="font-size: 12px; color: #64748b;">Total Balance</div>
                    </div>
                    <div class="stat-item" style="text-align: center; padding: 16px; background: #f8fafc; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: 600; color: #1e293b;">{{ $stats['total_transactions'] }}</div>
                        <div style="font-size: 12px; color: #64748b;">Transactions</div>
                    </div>
                    <div class="stat-item" style="text-align: center; padding: 16px; background: #f8fafc; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: 600; color: #1e293b;">
                            @if($stats['last_transaction'])
                                {{ $stats['last_transaction']->created_at->diffForHumans() }}
                            @else
                                Never
                            @endif
                        </div>
                        <div style="font-size: 12px; color: #64748b;">Last Activity</div>
                    </div>
                </div>

                @if($user->accounts->count() > 0)
                    <h4 style="margin-bottom: 16px; font-size: 16px; color: #374151;">Bank Accounts</h4>
                    <div style="display: grid; gap: 16px;">
                        @foreach($user->accounts as $account)
                            <div style="padding: 16px; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <div>
                                        <div style="font-weight: 600; font-family: monospace;">{{ $account->account_number }}</div>
                                        <div style="font-size: 12px; color: #64748b; text-transform: capitalize;">{{ $account->account_type }}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-weight: 600; color: #1e293b;">₱{{ number_format($account->balance, 2) }}</div>
                                        <span class="status-badge status-{{ $account->status }}">{{ ucfirst($account->status) }}</span>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="font-size: 12px; color: #64748b;">
                                        {{ $account->transactions->count() }} transactions
                                    </div>
                                    <a href="{{ route('admin.accounts.show', $account) }}" class="btn btn-sm btn-outline">
                                        <i class="fas fa-eye"></i>
                                        View Details
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    @if($user->accounts->count() > 0)
    <div class="card" style="margin-top: 32px;">
        <div class="card-header">
            <h3 class="card-title">Recent Transactions</h3>
            <a href="{{ route('admin.transactions') }}?search={{ $user->email }}" class="btn btn-outline">
                <i class="fas fa-arrow-right"></i>
                View All
            </a>
        </div>
        <div class="card-body">
            @php
                $recentTransactions = $user->accounts->flatMap->transactions->sortByDesc('created_at')->take(10);
            @endphp
            
            @if($recentTransactions->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentTransactions as $transaction)
                            <tr>
                                <td>
                                    <span style="font-family: monospace; font-size: 12px;">
                                        {{ $transaction->transaction_id }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-family: monospace;">{{ $transaction->account->account_number }}</span>
                                </td>
                                <td>
                                    <span style="text-transform: capitalize;">{{ str_replace('_', ' ', $transaction->type) }}</span>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: {{ $transaction->isDebit() ? '#ef4444' : '#10b981' }};">
                                        {{ $transaction->isDebit() ? '-' : '+' }}₱{{ number_format($transaction->amount, 2) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $transaction->status }}">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>
                                <td>{{ $transaction->created_at->format('M j, g:i A') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state" style="padding: 40px 20px;">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No Transactions</h3>
                    <p>This user hasn't made any transactions yet.</p>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>

<!-- Status Update Modal -->
<div class="modal" id="statusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Update User Status</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form id="statusForm" method="POST">
            @csrf
            @method('PATCH')
            <div class="modal-body">
                <p>Are you sure you want to change this user's status?</p>
                <div class="form-group">
                    <label>Reason (optional)</label>
                    <textarea name="reason" placeholder="Reason for status change..." rows="3"></textarea>
                </div>
                <input type="hidden" name="status" id="newStatus">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Admin Toggle Modal -->
<div class="modal" id="adminModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Toggle Admin Status</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form id="adminForm" method="POST">
            @csrf
            @method('PATCH')
            <div class="modal-body">
                <p>Choose admin role level:</p>
                <div class="form-group">
                    <label>Admin Role</label>
                    <select name="admin_role">
                        <option value="admin">Administrator</option>
                        <option value="moderator">Moderator</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Admin Status</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateUserStatus(userId, status) {
    document.getElementById('newStatus').value = status;
    document.getElementById('statusForm').action = '/admin/users/' + userId + '/status';
    document.getElementById('statusModal').style.display = 'flex';
}

function toggleAdmin(userId) {
    document.getElementById('adminForm').action = '/admin/users/' + userId + '/admin';
    document.getElementById('adminModal').style.display = 'flex';
}

// Modal handling
document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', function() {
        this.closest('.modal').style.display = 'none';
    });
});
</script>
@endsection