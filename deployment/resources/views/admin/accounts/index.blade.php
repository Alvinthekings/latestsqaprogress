@extends('admin.layout')

@section('title', 'Account Management')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Account Management</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / Accounts
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('admin.accounts.export') }}" class="btn btn-outline">
            <i class="fas fa-download"></i>
            Export
        </a>
    </div>
</div>

<div class="content-padding">
    <!-- Filters -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.accounts') }}" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Account number or user name...">
                    </div>
                    <div class="filter-group">
                        <label>Account Type</label>
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="savings" {{ request('type') == 'savings' ? 'selected' : '' }}>Savings</option>
                            <option value="checking" {{ request('type') == 'checking' ? 'selected' : '' }}>Checking</option>
                            <option value="fixed_deposit" {{ request('type') == 'fixed_deposit' ? 'selected' : '' }}>Fixed Deposit</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="frozen" {{ request('status') == 'frozen' ? 'selected' : '' }}>Frozen</option>
                            <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <div class="filter-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                Filter
                            </button>
                            <a href="{{ route('admin.accounts') }}" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Accounts List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Bank Accounts 
                <span class="text-muted">({{ $accounts->total() }} total)</span>
            </h3>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($accounts->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Account Holder</th>
                                <th>Type</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($accounts as $account)
                            <tr>
                                <td>
                                    <div>
                                        <div style="font-weight: 600; font-family: monospace;">{{ $account->account_number }}</div>
                                        <div class="text-muted">Branch: {{ $account->branch_code }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar-small">
                                            {{ substr($account->user->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="user-name">{{ $account->user->name }}</div>
                                            <div class="user-username">{{ $account->user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="text-transform: capitalize; font-weight: 500;">
                                        {{ str_replace('_', ' ', $account->account_type) }}
                                    </span>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 600;">₱{{ number_format($account->balance, 2) }}</div>
                                        <div class="text-muted">Available: ₱{{ number_format($account->available_balance, 2) }}</div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $account->status }}">
                                        {{ ucfirst($account->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="date-info">
                                        <div>{{ $account->created_at->format('M j, Y') }}</div>
                                        <div class="text-muted">{{ $account->created_at->format('g:i A') }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('admin.accounts.show', $account) }}" class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                            View
                                        </a>
                                        @if($account->status === 'active')
                                            <button class="btn btn-sm btn-outline" onclick="freezeAccount({{ $account->id }})">
                                                <i class="fas fa-lock"></i>
                                                Freeze
                                            </button>
                                        @elseif($account->status === 'frozen')
                                            <button class="btn btn-sm btn-outline" onclick="unfreezeAccount({{ $account->id }})">
                                                <i class="fas fa-unlock"></i>
                                                Unfreeze
                                            </button>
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
                    {{ $accounts->appends(request()->query())->links() }}
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-credit-card"></i>
                    <h3>No Accounts Found</h3>
                    <p>No bank accounts match your current filters.</p>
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
                <p>Are you sure you want to freeze this account? The account holder will not be able to perform any transactions.</p>
                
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
                <p>Are you sure you want to unfreeze this account? The account holder will be able to perform transactions again.</p>
                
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