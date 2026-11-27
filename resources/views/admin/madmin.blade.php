<?php
if (Auth('admin')->User()->dashboard_style == 'light') {
    $text = 'dark';
} else {
    $text = 'light';
}
?>
@extends('layouts.app')
@section('content')
    @include('admin.topmenu')
    @include('admin.sidebar')
    <div class="main-panel ">
        <div class="content ">
            <div class="page-inner">
                <div class="admin-page-head">
                    <div>
                        <h1 class="title1 mb-1">Administrators</h1>
                        <p class="text-muted mb-0">People who can sign in to this admin panel</p>
                    </div>
                    <a href="{{ url('/admin/dashboard/addmanager') }}" class="btn btn-primary">
                        <i class="fas fa-user-plus mr-1"></i> Add admin
                    </a>
                </div>
                <x-danger-alert />
                <x-success-alert />

                <div class="mb-5 row">
                    <div class="col p-4 shadow card ">
                        <div class="admin-desktop-table admin-table-fit">
                            <table id="ShipTable" class="table table-hover admin-compact-table">
                                <thead>
                                    <tr>
                                        <th>Admin</th>
                                        <th>Role</th>
                                        <th class="text-right" style="width:52px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($admins as $admin)
                                        @php
                                            $adminBlocked = strtolower(trim((string) ($admin->acnt_type_active ?? ''))) === 'blocked'
                                                || strtolower(trim((string) ($admin->status ?? ''))) === 'blocked';
                                        @endphp
                                        <tr>
                                            <td>
                                                <span class="admin-cell-stack">
                                                    <strong>{{ $admin->firstName }}</strong>
                                                    <small>{{ $admin->email }}</small>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="admin-cell-stack">
                                                    <span>{{ $admin->type }}</span>
                                                    <small>
                                                        <span class="badge {{ $adminBlocked ? 'badge-danger' : 'badge-success' }}">
                                                            {{ $adminBlocked ? 'blocked' : 'active' }}
                                                        </span>
                                                    </small>
                                                </span>
                                            </td>
                                            <td class="text-right">
                                                <div class="dropdown">
                                                    <button class="btn btn-light btn-sm admin-kebab" type="button"
                                                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Actions">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        <a href="#" data-toggle="modal" data-target="#edituser{{ $admin->id }}" class="dropdown-item">
                                                            <i class="fas fa-pen mr-2"></i> Edit
                                                        </a>
                                                        <a href="#" data-toggle="modal" data-target="#resetpswdModal{{ $admin->id }}" class="dropdown-item">
                                                            <i class="fas fa-key mr-2"></i> Set password
                                                        </a>
                                                        <a href="#" data-toggle="modal" data-target="#sendmailModal{{ $admin->id }}" class="dropdown-item">
                                                            <i class="fas fa-envelope mr-2"></i> Send email
                                                        </a>
                                                        @if ($adminBlocked)
                                                            <a class="dropdown-item text-success" href="{{ url('admin/dashboard/unblock') }}/{{ $admin->id }}">
                                                                <i class="fas fa-unlock mr-2"></i> Unblock
                                                            </a>
                                                        @else
                                                            <a class="dropdown-item text-warning" href="{{ url('admin/dashboard/ublock') }}/{{ $admin->id }}">
                                                                <i class="fas fa-lock mr-2"></i> Block
                                                            </a>
                                                        @endif
                                                        <div class="dropdown-divider"></div>
                                                        <a href="#" data-toggle="modal" data-target="#deleteModal{{ $admin->id }}" class="dropdown-item text-danger">
                                                            <i class="fas fa-trash mr-2"></i> Delete
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="admin-mobile-list">
                            @foreach ($admins as $admin)
                                @php
                                    $adminBlocked = strtolower(trim((string) ($admin->acnt_type_active ?? ''))) === 'blocked'
                                        || strtolower(trim((string) ($admin->status ?? ''))) === 'blocked';
                                @endphp
                                <x-admin.mobile-list-card
                                    :title="$admin->firstName"
                                    :subtitle="$admin->email"
                                    :badge="$admin->type"
                                    :badge-class="$adminBlocked ? 'badge-danger' : 'badge-success'"
                                    :meta="[
                                        ['label' => 'Status', 'value' => $adminBlocked ? 'blocked' : 'active'],
                                    ]"
                                >
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-light btn-sm admin-kebab" type="button"
                                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Actions">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            <a href="#" data-toggle="modal" data-target="#edituser{{ $admin->id }}" class="dropdown-item">Edit</a>
                                            <a href="#" data-toggle="modal" data-target="#resetpswdModal{{ $admin->id }}" class="dropdown-item">Set password</a>
                                            @if ($adminBlocked)
                                                <a class="dropdown-item" href="{{ url('admin/dashboard/unblock') }}/{{ $admin->id }}">Unblock</a>
                                            @else
                                                <a class="dropdown-item" href="{{ url('admin/dashboard/ublock') }}/{{ $admin->id }}">Block</a>
                                            @endif
                                            <a href="#" data-toggle="modal" data-target="#deleteModal{{ $admin->id }}" class="dropdown-item text-danger">Delete</a>
                                        </div>
                                    </div>
                                </x-admin.mobile-list-card>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modals must sit outside <table>/<tr> or browsers break the layout and form posts. --}}
        @foreach ($admins as $admin)
            <div id="resetpswdModal{{ $admin->id }}" class="modal fade" role="dialog" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Set Password</h4>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body p-3">
                            <p>
                                Set a new password for {{ $admin->firstName }}
                                <span class="text-muted">({{ $admin->email }})</span>
                            </p>
                            <p class="text-muted small mb-3">This is the only place to change an admin password. Edit is for name, email, phone, and role only.</p>
                            <form method="post" action="{{ route('setadminpass') }}" autocomplete="off">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $admin->id }}">
                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" class="form-control"
                                        required minlength="8" autocomplete="new-password"
                                        placeholder="Min. 8 characters">
                                </div>
                                <div class="form-group">
                                    <label>Confirm Password</label>
                                    <input type="password" name="new_password_confirmation"
                                        class="form-control" required minlength="8"
                                        autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn btn-warning">Save Password</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div id="deleteModal{{ $admin->id }}" class="modal fade" role="dialog" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Delete Manager</h4>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body p-3">
                            <p>Are you sure you want to delete {{ $admin->firstName }}?</p>
                            <a class="btn btn-danger" href="{{ url('admin/dashboard/deleletadmin') }}/{{ $admin->id }}">Yes, I'm sure</a>
                        </div>
                    </div>
                </div>
            </div>

            <div id="edituser{{ $admin->id }}" class="modal fade" role="dialog" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Edit admin</h4>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <form style="padding:3px;" role="form" method="post"
                                action="{{ route('editadmin') }}" autocomplete="off">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $admin->id }}">
                                <h5>First name</h5>
                                <input style="padding:5px;" class="form-control"
                                    value="{{ $admin->firstName }}" type="text"
                                    name="fname" required><br />
                                <h5>Last name</h5>
                                <input style="padding:5px;" class="form-control"
                                    value="{{ $admin->lastName }}" type="text"
                                    name="l_name" required><br />
                                <h5>Email</h5>
                                <input style="padding:5px;" class="form-control"
                                    value="{{ $admin->email }}" type="email"
                                    name="email" required autocomplete="off"><br />
                                <h5>Phone</h5>
                                <input style="padding:5px;" class="form-control"
                                    value="{{ $admin->phone }}" type="text"
                                    name="phone"><br />
                                <h5>Type</h5>
                                <select class="form-control" name="type">
                                    @php $adminRoles = ['Super Admin', 'Admin', 'Conversion Agent']; @endphp
                                    @if ($admin->type && !in_array($admin->type, $adminRoles, true))
                                        <option value="{{ $admin->type }}" selected>{{ $admin->type }}</option>
                                    @endif
                                    @foreach ($adminRoles as $role)
                                        <option value="{{ $role }}" {{ $admin->type === $role ? 'selected' : '' }}>{{ $role }}</option>
                                    @endforeach
                                </select><br />
                                <p class="text-muted small">To change their password, use <strong>Set password</strong> from the actions menu.</p>
                                <input type="submit" class="btn btn-info" value="Update account">
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div id="sendmailModal{{ $admin->id }}" class="modal fade" role="dialog" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Send Email Message</h4>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <p>This message will be sent to {{ $admin->firstName }}</p>
                            <form role="form" method="post" action="{{ route('sendmailtoadmin') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $admin->id }}">
                                <div class="form-group">
                                    <input type="text" name="subject" class="form-control" placeholder="Enter Email Subject">
                                </div>
                                <div class="form-group">
                                    <textarea class="form-control" name="message" rows="3" placeholder="Type your message here" required></textarea>
                                </div>
                                <div class="form-group">
                                    <input type="submit" class="btn btn-primary" value="Send">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
