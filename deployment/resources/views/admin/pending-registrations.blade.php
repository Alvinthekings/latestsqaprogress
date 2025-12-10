@extends('admin.layout')

@section('title', 'Pending Registrations')

@section('content')
<div class="admin-header">
    <div class="header-left">
        <h1>Pending Registrations</h1>
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a> / Pending Registrations
        </div>
    </div>
    <div class="header-right">
        <button class="btn btn-primary" onclick="approveAll()">
            <i class="fas fa-check-double"></i>
            Approve All
        </button>
    </div>
</div>

<div class="content-padding">
    @if(isset($pendingRegistrations) && $pendingRegistrations->count() > 0)
        <!-- Summary Stats -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px;">
            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #ff6b9d, #ff8a9b); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
                        <i class="fas fa-user-clock" style="font-size: 20px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 4px;">{{ $stats['total_pending'] }}</h3>
                    <p style="color: #6b7280; font-size: 14px;">Pending Reviews</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #059669); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
                        <i class="fas fa-calendar-day" style="font-size: 20px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 4px;">{{ $stats['today_pending'] }}</h3>
                    <p style="color: #6b7280; font-size: 14px;">Registered Today</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b, #d97706); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 20px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 4px;">{{ $stats['expired_pending'] }}</h3>
                    <p style="color: #6b7280; font-size: 14px;">Expired</p>
                </div>
            </div>
        </div>

        <!-- Pending Registrations List -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Registration Requests</h3>
                <div class="card-actions">
                    <button class="btn btn-outline" onclick="refreshList()">
                        <i class="fas fa-sync-alt"></i>
                        Refresh
                    </button>
                </div>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>
                                    <input type="checkbox" id="selectAll" onchange="toggleAll(this)">
                                </th>
                                <th>User Information</th>
                                <th>Contact Details</th>
                                <th>Financial Info</th>
                                <th>Verification</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingRegistrations as $registration)
                            <tr>
                                <td>
                                    <input type="checkbox" class="registration-checkbox" value="{{ $registration->id }}">
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar-small">
                                            {{ substr($registration->first_name, 0, 1) }}{{ substr($registration->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="user-name">{{ $registration->first_name }} {{ $registration->last_name }}</div>
                                            <div class="user-username">{{ $registration->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <div>{{ $registration->phone }}</div>
                                        <div class="text-muted">{{ $registration->city ?? 'N/A' }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: 500;">{{ $registration->occupation ?? 'Not specified' }}</div>
                                        <div class="text-muted">₱{{ number_format($registration->monthly_income ?? 0) }}/mo</div>
                                        <div style="font-size: 12px; color: #059669;">
                                            Initial: ₱{{ number_format($registration->initial_deposit ?? 0) }}
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        @if($registration->verified_at)
                                            <span class="status-badge status-active">
                                                <i class="fas fa-check"></i> Verified
                                            </span>
                                        @else
                                            <span class="status-badge status-pending">
                                                <i class="fas fa-clock"></i> Pending
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="date-info">
                                        <div>{{ $registration->created_at->format('M j, Y') }}</div>
                                        <div class="text-muted">{{ $registration->created_at->format('g:i A') }}</div>
                                        <div style="font-size: 11px; color: #6b7280;">
                                            {{ $registration->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-primary btn-sm" onclick="approveRegistration({{ $registration->id }})">
                                            <i class="fas fa-check"></i>
                                            Approve
                                        </button>
                                        <button class="btn btn-outline btn-sm" onclick="rejectRegistration({{ $registration->id }})">
                                            <i class="fas fa-times"></i>
                                            Reject
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <i class="fas fa-user-check"></i>
                    <h3>No Pending Registrations</h3>
                    <p>All registration requests have been processed. Great job!</p>
                    <button class="btn btn-outline" onclick="refreshList()" style="margin-top: 16px;">
                        <i class="fas fa-sync-alt"></i>
                        Refresh List
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<!-- Approve Registration Modal -->
<div id="approveModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Approve Registration</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="approveForm" method="POST">
            @csrf
            <div class="modal-body">
                <p>Are you sure you want to approve this registration?</p>
                <p>This will create a user account and send welcome email to the applicant.</p>
                
                <div class="form-group">
                    <label for="welcome_message">Welcome Message (Optional)</label>
                    <textarea id="welcome_message" name="welcome_message" rows="3" placeholder="Add a personal welcome message..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i>
                    Approve Registration
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Registration Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reject Registration</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="rejectForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-body">
                <p>Are you sure you want to reject this registration?</p>
                <p>The applicant will be notified via email about the rejection.</p>
                
                <div class="form-group">
                    <label for="rejection_reason">Reason for Rejection</label>
                    <textarea id="rejection_reason" name="reason" rows="3" placeholder="Enter reason for rejecting this registration..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-times"></i>
                    Reject Registration
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
let currentRegistrationId = null;

function approveRegistration(registrationId) {
    currentRegistrationId = registrationId;
    const modal = document.getElementById('approveModal');
    const form = document.getElementById('approveForm');
    form.action = `/admin/pending-registrations/${registrationId}/approve`;
    modal.style.display = 'flex';
}

function rejectRegistration(registrationId) {
    currentRegistrationId = registrationId;
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.action = `/admin/pending-registrations/${registrationId}/reject`;
    modal.style.display = 'flex';
}

function approveAll() {
    const checkboxes = document.querySelectorAll('.registration-checkbox:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one registration to approve.');
        return;
    }
    
    if (confirm(`Are you sure you want to approve ${checkboxes.length} registration(s)?`)) {
        const ids = Array.from(checkboxes).map(cb => cb.value);
        
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/admin/pending-registrations/approve-multiple';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        form.appendChild(csrfToken);
        
        const idsInput = document.createElement('input');
        idsInput.type = 'hidden';
        idsInput.name = 'registration_ids';
        idsInput.value = JSON.stringify(ids);
        form.appendChild(idsInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.registration-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
}

function refreshList() {
    window.location.reload();
}

function closeModal() {
    document.getElementById('approveModal').style.display = 'none';
    document.getElementById('rejectModal').style.display = 'none';
    currentRegistrationId = null;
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