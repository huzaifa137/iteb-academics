@extends('layouts-side-bar.master')

@section('content')
    <div class="side-app role-management-theme">
        @include('layouts.role-management-theme')

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        @include('layouts.user-rights-headers')
                    </div>
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Assign System Rights to Roles</h4>
                    </div>
                    <div class="card-body">
                        @forelse ($roles as $role)
                            @php
                                $roleId = 'role_' . $role->id;
                                $checkedFeatures = collect($permissionsByRole[$role->id] ?? [])
                                    ->filter(fn($permission) => $permission->is_marked)
                                    ->pluck('feature')
                                    ->all();
                                $assignedUserIds = $role->users->pluck('id')->all();
                            @endphp

                            <section class="card border mb-4">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 text-success">{{ $role->name }}</h5>
                                </div>
                                <div class="card-body">
                                    <form class="permission-form" data-role-id="{{ $role->id }}">
                                        @csrf
                                        @if ($permissions->isNotEmpty())
                                            {{-- phones only: the table header is hidden there, so these keep the "select all" boxes --}}
                                            <div class="rights-mobile-bar d-md-none">
                                                <label class="rights-mobile-item">
                                                    <input type="checkbox" class="select-all-rows" aria-label="Select all module rights">
                                                    <span>All</span>
                                                </label>
                                                @foreach (['add', 'view', 'edit', 'delete'] as $action)
                                                    <label class="rights-mobile-item">
                                                        <input type="checkbox" class="select-all-action"
                                                            data-action="{{ $action }}"
                                                            aria-label="Select all {{ $action }} rights">
                                                        <span>{{ ucfirst($action) }}</span>
                                                    </label>
                                                @endforeach
                                            </div>

                                            <div class="table-responsive">
                                                <table class="table table-bordered align-middle mb-0 rights-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th class="text-center">
                                                                <input type="checkbox" class="select-all-rows"
                                                                    aria-label="Select all module rights">
                                                            </th>
                                                            <th>System Module</th>
                                                            @foreach (['add', 'view', 'edit', 'delete'] as $action)
                                                                <th class="text-center">
                                                                    <input type="checkbox" class="select-all-action"
                                                                        data-action="{{ $action }}"
                                                                        aria-label="Select all {{ $action }} rights">
                                                                    {{ ucfirst($action) }}
                                                                </th>
                                                            @endforeach
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($permissions as $module)
                                                            <tr>
                                                                <td class="text-center rights-select">
                                                                    <input type="checkbox" class="select-row"
                                                                        aria-label="Select all rights for {{ $module->label }}">
                                                                </td>
                                                                <td class="rights-module">{{ $module->label }}</td>
                                                                @foreach (['add', 'view', 'edit', 'delete'] as $action)
                                                                    @php($featureKey = $action . '_' . $module->key)
                                                                    <td class="text-center rights-cell" data-label="{{ ucfirst($action) }}">
                                                                        <input type="checkbox"
                                                                            class="form-check-input permission-checkbox"
                                                                            name="permissions[]"
                                                                            value="{{ $featureKey }}"
                                                                            data-action="{{ $action }}"
                                                                            {{ in_array($featureKey, $checkedFeatures, true) ? 'checked' : '' }}>
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="text-end mt-3 rights-save">
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i> Save Rights
                                                </button>
                                            </div>
                                        @else
                                            <div class="alert alert-warning mb-0" role="alert">
                                                No system modules are configured for role rights.
                                            </div>
                                        @endif
                                    </form>

                                    <hr>

                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                                        <h6 class="mb-2">Users assigned to this role</h6>
                                        <div class="d-flex gap-2 user-add-box">
                                            <select class="form-select add-user-select" aria-label="Select a user">
                                                <option value="">Select a system user</option>
                                                @foreach ($users as $user)
                                                    @if (!in_array($user->id, $assignedUserIds))
                                                        <option value="{{ $user->id }}">
                                                            {{ $user->firstname ?: $user->name }} ({{ $user->email }})
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-success add-user-to-role"
                                                data-role-id="{{ $role->id }}">
                                                Add User
                                            </button>
                                        </div>
                                    </div>

                                    @forelse ($role->users as $user)
                                        <span class="badge rounded-pill user-chip me-2 mb-2">
                                            {{ $user->firstname ?: $user->name }} ({{ $user->email }})
                                            <button type="button" class="btn-remove-user ms-2"
                                                data-role-id="{{ $role->id }}" data-user-id="{{ $user->id }}"
                                                aria-label="Remove user from role">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </span>
                                    @empty
                                        <p class="text-muted mb-0">No users assigned to this role yet.</p>
                                    @endforelse
                                </div>
                            </section>
                        @empty
                            <div class="alert alert-success mb-0">Create a role before assigning rights.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .role-management-theme .add-user-select {
            min-width: 260px;
        }

        .role-management-theme .btn-remove-user {
            border: 0;
            padding: 0;
            color: #fff;
            background: transparent;
        }

        /* the "select all" strip is for phones only */
        .role-management-theme .rights-mobile-bar { display: none; }

        /* ---------- tablets and phones ---------- */
        @media (max-width: 767.98px) {
            .role-management-theme .card-body { padding: 12px; }
            .role-management-theme .card-header { padding: 12px; }
            .role-management-theme .card-header h4 { font-size: 18px; }

            /* select-all strip */
            .role-management-theme .rights-mobile-bar {
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                gap: 6px;
                margin-bottom: 12px;
                padding: 8px;
                border: 1px solid #dee2e6;
                border-radius: 10px;
                background: #f8f9fa;
            }
            .role-management-theme .rights-mobile-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
                margin: 0;
                font-size: 12px;
                font-weight: 600;
                text-align: center;
                cursor: pointer;
            }
            .role-management-theme .rights-mobile-item input { width: 20px; height: 20px; }

            /* the table turns into one card per module */
            .role-management-theme .table-responsive { overflow-x: visible; }
            .role-management-theme .rights-table,
            .role-management-theme .rights-table tbody { display: block; width: 100%; border: 0; }
            .role-management-theme .rights-table thead { display: none; }
            .role-management-theme .rights-table tr {
                display: grid;
                grid-template-columns: 44px repeat(4, minmax(0, 1fr));
                align-items: center;
                row-gap: 10px;
                margin-bottom: 12px;
                padding: 10px;
                border: 1px solid #dee2e6;
                border-radius: 10px;
                background: #fff;
            }
            .role-management-theme .rights-table td {
                display: block;
                width: auto;
                padding: 0;
                border: 0;
                background: transparent;
            }
            .role-management-theme .rights-table td.rights-select { grid-column: 1; }
            .role-management-theme .rights-table td.rights-module {
                grid-column: 2 / -1;
                font-weight: 600;
                font-size: 15px;
            }
            .role-management-theme .rights-table td.rights-cell {
                padding: 8px 2px 2px;
                border-top: 1px solid #eef0f2;
            }
            .role-management-theme .rights-table td.rights-cell:nth-of-type(3) { grid-column: 2; }
            .role-management-theme .rights-table td.rights-cell::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 4px;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                color: #6c757d;
            }
            .role-management-theme .rights-table td input[type="checkbox"] { width: 22px; height: 22px; }

            .role-management-theme .rights-save { text-align: stretch !important; }
            .role-management-theme .rights-save .btn { width: 100%; }
        }

        @media (max-width: 576px) {
            .role-management-theme .add-user-select {
                min-width: 0;
                width: 100%;
            }

            .role-management-theme .user-add-box { width: 100%; flex-wrap: wrap; }
            .role-management-theme .user-add-box .btn { width: 100%; }

            .role-management-theme .user-chip {
                display: inline-flex;
                align-items: center;
                max-width: 100%;
                white-space: normal;
                text-align: left;
                word-break: break-word;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(function () {
            $('.permission-form').each(function () {
                const form = $(this);

                form.find('.select-all-rows').on('change', function () {
                    form.find('.select-all-rows').prop('checked', this.checked);
                    form.find('.select-row, .permission-checkbox').prop('checked', this.checked);
                });

                form.find('.select-row').on('change', function () {
                    $(this).closest('tr').find('.permission-checkbox').prop('checked', this.checked);
                });

                form.find('.select-all-action').on('change', function () {
                    const action = $(this).data('action');
                    form.find('.select-all-action[data-action="' + action + '"]').prop('checked', this.checked);
                    form.find('.permission-checkbox[data-action="' + action + '"]')
                        .prop('checked', this.checked);
                });

                form.on('submit', function (event) {
                    event.preventDefault();
                    const permissions = form.find('.permission-checkbox:checked').map(function () {
                        return { feature: this.value };
                    }).get();

                    $.ajax({
                        url: '{{ route('store.multiple.permissions') }}',
                        method: 'POST',
                        contentType: 'application/json',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        data: JSON.stringify({
                            role_id: form.data('role-id'),
                            permissions: permissions
                        }),
                        success: function (response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Saved',
                                text: response.message,
                                confirmButtonColor: '#198754'
                            }).then(() => location.reload());
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Unable to save rights',
                                text: xhr.responseJSON?.message || 'Please try again.',
                                confirmButtonColor: '#198754'
                            });
                        }
                    });
                });
            });

            $('.add-user-to-role').on('click', function () {
                const roleId = $(this).data('role-id');
                const userId = $(this).siblings('.add-user-select').val();
                if (!userId) {
                    Swal.fire({ icon: 'warning', title: 'Select a user first', confirmButtonColor: '#198754' });
                    return;
                }

                $.ajax({
                    url: '{{ route('roles.add-user') }}',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: { role_id: roleId, user_id: userId },
                    success: function () { location.reload(); },
                    error: function (xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Unable to assign user',
                            text: xhr.responseJSON?.message || 'Please try again.',
                            confirmButtonColor: '#198754'
                        });
                    }
                });
            });

            $('.btn-remove-user').on('click', function () {
                $.ajax({
                    url: '{{ route('roles.removeUser') }}',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: {
                        role_id: $(this).data('role-id'),
                        user_id: $(this).data('user-id')
                    },
                    success: function () { location.reload(); },
                    error: function (xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Unable to remove user',
                            text: xhr.responseJSON?.message || 'Please try again.',
                            confirmButtonColor: '#198754'
                        });
                    }
                });
            });
        });
    </script>
@endsection