@extends('admin.layout')

@section('title', 'Users Management')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Users Management</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / Users
        </div>
    </div>
    <div class="header-right">
        <a href="{{ route('register') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            Add New User
        </a>
    </div>
</div>

<div class="content-padding">
    <!-- Filters -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users') }}" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, or username...">
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="banned" {{ request('status') == 'banned' ? 'selected' : '' }}>Banned</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>User Type</label>
                        <select name="admin_filter">
                            <option value="">All Users</option>
                            <option value="admins" {{ request('admin_filter') == 'admins' ? 'selected' : '' }}>Admins Only</option>
                            <option value="users" {{ request('admin_filter') == 'users' ? 'selected' : '' }}>Regular Users</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <div class="filter-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                Filter
                            </button>
                            <a href="{{ route('admin.users') }}" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                All Users ({{ $users->total() }})
            </h3>
            <div class="card-actions">
                <a href="{{ route('admin.export') }}?type=users&format=csv" class="btn btn-outline">
                    <i class="fas fa-download"></i>
                    Export CSV
                </a>
            </div>
        </div>
        <div class="card-body">
            @if($users->count() > 0)
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Accounts</th>
                                <th>Status</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $user)
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar-small">
                                            {{ substr($user->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="user-name">{{ $user->name }}</div>
                                            <div class="user-username">{{ $user->username ?: $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <div>{{ $user->email }}</div>
                                        @if($user->phone)
                                            <div class="text-muted">{{ $user->phone }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="account-info">
                                        <span class="account-count">{{ $user->accounts->count() }} account(s)</span>
                                        @if($user->accounts->count() > 0)
                                            <div class="text-muted">
                                                ₱{{ number_format($user->accounts->sum('balance'), 2) }} total
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $user->status }}">
                                        {{ $user->formatted_status }}
                                    </span>
                                </td>
                                <td>
                                    @if($user->isAdmin())
                                        <span class="admin-badge">
                                            <i class="fas fa-shield-alt"></i>
                                            {{ $user->formatted_admin_role }}
                                        </span>
                                    @else
                                        <span class="text-muted">User</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="date-info">
                                        <div>{{ $user->created_at->format('M j, Y') }}</div>
                                        <div class="text-muted">{{ $user->created_at->diffForHumans() }}</div>
                                    </div>
                                </td>
                                <td>
                                    @if($user->last_login_at)
                                        <div class="date-info">
                                            <div>{{ $user->last_login_at->format('M j, Y') }}</div>
                                            <div class="text-muted">{{ $user->last_login_at->diffForHumans() }}</div>
                                        </div>
                                    @else
                                        <span class="text-muted">Never</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        @if($user->id != auth()->id())
                                            <!-- Status Change Dropdown -->
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline dropdown-toggle" type="button">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                                <div class="dropdown-menu">
                                                    @if($user->status == 'active')
                                                        <a href="#" class="dropdown-item" onclick="updateUserStatus({{ $user->id }}, 'suspended')">
                                                            <i class="fas fa-pause"></i> Suspend User
                                                        </a>
                                                        <a href="#" class="dropdown-item" onclick="updateUserStatus({{ $user->id }}, 'banned')">
                                                            <i class="fas fa-ban"></i> Ban User
                                                        </a>
                                                    @elseif($user->status == 'suspended')
                                                        <a href="#" class="dropdown-item" onclick="updateUserStatus({{ $user->id }}, 'active')">
                                                            <i class="fas fa-play"></i> Reactivate User
                                                        </a>
                                                        <a href="#" class="dropdown-item" onclick="updateUserStatus({{ $user->id }}, 'banned')">
                                                            <i class="fas fa-ban"></i> Ban User
                                                        </a>
                                                    @elseif($user->status == 'banned')
                                                        <a href="#" class="dropdown-item" onclick="updateUserStatus({{ $user->id }}, 'active')">
                                                            <i class="fas fa-play"></i> Reactivate User
                                                        </a>
                                                    @endif
                                                    
                                                    <div class="dropdown-divider"></div>
                                                    
                                                    @if($user->isAdmin())
                                                        <a href="#" class="dropdown-item" onclick="toggleAdmin({{ $user->id }})">
                                                            <i class="fas fa-user-minus"></i> Remove Admin
                                                        </a>
                                                    @else
                                                        <a href="#" class="dropdown-item" onclick="toggleAdmin({{ $user->id }})">
                                                            <i class="fas fa-user-shield"></i> Make Admin
                                                        </a>
                                                    @endif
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
                    {{ $users->links() }}
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>No users found</h3>
                    <p>No users match your current filters.</p>
                    <a href="{{ route('admin.users') }}" class="btn btn-primary">Clear Filters</a>
                </div>
            @endif
        </div>
    </div>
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