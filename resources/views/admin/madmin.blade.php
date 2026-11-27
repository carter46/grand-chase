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
                                        <th>Phone</th>
                                        <th>Role</th>
                                        <th class="text-right"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($admins as $admin)
                                        @php $adminBlocked = strtolower(trim((string) ($admin->acnt_type_active ?? ''))) === 'blocked' || strtolower(trim((string) ($admin->status ?? ''))) === 'blocked'; @endphp
                                        <tr>
                                            <td data-order="{{ $admin->id }}">
                                                <span class="admin-cell-stack">
                                                    <strong>{{ $admin->firstName }} {{ $admin->lastName }}</strong>
                                                    <small>{{ $admin->email }}</small>
                                                </span>
                                            </td>
                                            <td>{{ $admin->phone ?: '—' }}</td>
                                            <td>
                                                <span class="admin-cell-stack">
                                                    <span>{{ $admin->type }}</span>
                                                    <small><span class="badge {{ $adminBlocked ? 'badge-danger' : 'badge-success' }}">{{ $admin->acnt_type_active ?: 'blocked' }}</span></small>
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


                                        <!-- Set admin password Modal (Axion-style: enter new password) -->
                                        <div id="resetpswdModal{{ $admin->id }}" class="modal fade" role="dialog">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header  ">
                                                        <h4 class="modal-title ">Set Password</h4>
                                                        <button type="button" class="close "
                                                            data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body  p-3">
                                                        <p class="">Set a new password for
                                                            {{ $admin->firstName }} {{ $admin->lastName }}
                                                            <span class="text-muted">({{ $admin->email }})</span>
                                                        </p>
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
                                        <!-- /Set admin password Modal -->

                                        <!-- Delete user Modal -->
                                        <div id="deleteModal{{ $admin->id }}" class="modal fade" role="dialog">
                                            <div class="modal-dialog">

                                                <!-- Modal content-->
                                                <div class="modal-content">
                                                    <div class="modal-header ">

                                                        <h4 class="modal-title ">Delete Manager</strong></h4>
                                                        <button type="button" class="close "
                                                            data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body  p-3">
                                                        <p class="">Are you sure you want to delete
                                                            {{ $admin->firstName }}</p>
                                                        <a class="btn btn-danger"
                                                            href="{{ url('admin/dashboard/deleletadmin') }}/{{ $admin->id }}">Yes
                                                            i'm sure</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- /Delete user Modal -->

                                        <!-- Edit user Modal -->
                                        <div id="edituser{{ $admin->id }}" class="modal fade" role="dialog">
                                            <div class="modal-dialog">
                                                <!-- Modal content-->
                                                <div class="modal-content">
                                                    <div class="modal-header ">

                                                        <h4 class="modal-title ">Edit user details.</strong></h4>
                                                        <button type="button" class="close "
                                                            data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body ">
                                                        <form style="padding:3px;" role="form" method="post"
                                                            action="{{ route('editadmin') }}" autocomplete="off">
                                                            <h5 class=" ">Firstname</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                value="{{ $admin->firstName }}" type="text"
                                                                name="fname" required><br />
                                                            <h5 class=" ">Lastname</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                value="{{ $admin->lastName }}" type="text"
                                                                name="l_name" required><br />
                                                            <h5 class=" ">Email</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                value="{{ $admin->email }}" type="email"
                                                                name="email" required autocomplete="off"><br />
                                                            <h5 class=" ">Phone Number</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                value="{{ $admin->phone }}" type="text"
                                                                name="phone" required>
                                                            <br>
                                                            <h5 class=" ">Type</h5>
                                                            <select class="form-control  " name="type">
                                                                @php $adminRoles = ['Super Admin', 'Admin', 'Conversion Agent']; @endphp
                                                                @if ($admin->type && !in_array($admin->type, $adminRoles, true))
                                                                    <option value="{{ $admin->type }}" selected>{{ $admin->type }}</option>
                                                                @endif
                                                                @foreach ($adminRoles as $role)
                                                                    <option value="{{ $role }}" {{ $admin->type === $role ? 'selected' : '' }}>{{ $role }}</option>
                                                                @endforeach
                                                            </select><br>
                                                            <h5 class=" ">New Password (optional)</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                type="password" name="new_password" minlength="8"
                                                                autocomplete="new-password"
                                                                placeholder="Leave blank to keep current password"><br />
                                                            <h5 class=" ">Confirm New Password</h5>
                                                            <input style="padding:5px;" class="form-control  "
                                                                type="password" name="new_password_confirmation" minlength="8"
                                                                autocomplete="new-password"
                                                                placeholder="Only if changing password"><br />
                                                            <input type="hidden" name="_token"
                                                                value="{{ csrf_token() }}">
                                                            <input type="hidden" name="user_id"
                                                                value="{{ $admin->id }}">
                                                            <input type="submit" class="btn btn-info"
                                                                value="Update account">
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- /Edit user Modal -->
                                        <!-- send a single user email Modal-->
                                        <div id="sendmailModal{{ $admin->id }}" class="modal fade" role="dialog">
                                            <div class="modal-dialog">
                                                <!-- Modal content-->
                                                <div class="modal-content">
                                                    <div class="modal-header ">
                                                        <h4 class="modal-title ">Send Email Message</h4>
                                                        <button type="button" class="close "
                                                            data-dismiss="modal">&times;</button>
                                                    </div>

                                                    <div class="modal-body ">
                                                        <p class="">This message will be sent to
                                                            {{ $admin->firstName }} {{ $admin->lastName }} </p>
                                                        <form role="form" method="post"
                                                            action="{{ route('sendmailtoadmin') }}">
                                                            <input type="hidden" name="user_id"
                                                                value="{{ $admin->id }}">
                                                            <div class="form-group">
                                                                <input type="text" name="subject"
                                                                    class="form-control  "
                                                                    placeholder="Enter Email Subject">
                                                            </div>
                                                            <div class="form-group">
                                                                <textarea class="form-control  " name="message " row="3" placeholder="Type your message here" required></textarea>
                                                            </div>
                                                            <div class="form-group">
                                                                <input type="hidden" name="_token"
                                                                    value="{{ csrf_token() }}">
                                                                <input type="submit" class="btn btn-primary"
                                                                    value="Send">
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="admin-mobile-list">
                            @foreach ($admins as $admin)
                                <x-admin.mobile-list-card
                                    :title="trim($admin->firstName . ' ' . $admin->lastName)"
                                    :subtitle="$admin->email"
                                    :badge="$admin->type"
                                    :badge-class="$admin->acnt_type_active == 'blocked' || $admin->acnt_type_active == null ? 'badge-danger' : 'badge-success'"
                                    :meta="[
                                        ['label' => 'ID', 'value' => $admin->id],
                                        ['label' => 'Phone', 'value' => $admin->phone],
                                        ['label' => 'Status', 'value' => $admin->acnt_type_active],
                                    ]"
                                >
                                    @if ($admin->acnt_type_active == null || $admin->acnt_type_active == 'blocked')
                                        <a class="btn btn-primary btn-sm" href="{{ url('admin/dashboard/unblock') }}/{{ $admin->id }}">Unblock</a>
                                    @else
                                        <a class="btn btn-danger btn-sm" href="{{ url('admin/dashboard/ublock') }}/{{ $admin->id }}">Block</a>
                                    @endif
                                    <a href="#" data-toggle="modal" data-target="#resetpswdModal{{ $admin->id }}" class="btn btn-warning btn-sm">Set Password</a>
                                    <a href="#" data-toggle="modal" data-target="#edituser{{ $admin->id }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <a href="#" data-toggle="modal" data-target="#deleteModal{{ $admin->id }}" class="btn btn-danger btn-sm">Delete</a>
                                </x-admin.mobile-list-card>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
