@extends('Layouts.LayoutApp')
@section('title', 'Create User')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Create User</h3>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@include('Layouts.LayoutErrors')

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" data-person-name maxlength="100" autocomplete="off" @class(['form-control', 'is-invalid' => $errors->has('name')]) required value="{{ old('name') }}">
                    @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" autocomplete="off" data-lpignore="true" data-1p-ignore="true" @class(['form-control', 'is-invalid' => $errors->has('email')]) required value="{{ old('email') }}">
                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" autocomplete="new-password" @class(['form-control', 'is-invalid' => $errors->has('password')]) required minlength="8" maxlength="32">
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Roles <span class="text-danger">*</span></label>
                    @php
                        $selectedRoles = old('roles', request()->filled('role') ? [(string) request()->query('role')] : []);
                        $selectedBranchId = old('branch_id', request()->query('branch_id'));
                    @endphp
                    <select name="roles[]" class="form-select" required multiple>
                        @foreach ($roles as $role)
                            @if ($role->name !== 'Student')
                                <option value="{{ $role->name }}" @selected(in_array($role->name, $selectedRoles, true))>{{ $role->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-text">Select every role required for this user. To enroll student accounts with academic profiles, please use <a href="{{ route('admin.students.create') }}">Students &gt; Add Student</a>.</div>
                    @error('roles')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('roles.0')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Campus / Branch</label>
                    <select name="branch_id" id="userBranchSelect" class="form-select">
                        <option value="">All Branches / Global (Admin only)</option>
                        @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>@endforeach
                    </select>
                    <div class="form-text">Super Admin and Institution Admin can use <strong>All Branches / Global</strong> or be assigned to a specific branch.</div>
                </div>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="must_change_password" value="1">
                        <label class="form-check-label">Force password change on next login</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create User</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        var roleSelect = document.querySelector('select[name="roles[]"]');
        var branchSelect = document.getElementById('userBranchSelect');
        var hasBranches = {{ $branches->isNotEmpty() ? 'true' : 'false' }};
        if (!roleSelect || !branchSelect) return;

        function syncBranchRequired() {
            var selected = Array.from(roleSelect.selectedOptions).map(function (o) { return o.value; });
            var isGlobalAdmin = selected.includes('Super Admin') || selected.includes('Institution Admin');
            var isBranchAdmin = selected.includes('Branch Admin');
            var blank = branchSelect.querySelector('option[value=""]');
            var real = Array.from(branchSelect.options).filter(function (o) { return o.value !== ''; });
            branchSelect.required = hasBranches && !isGlobalAdmin;
            // A Branch Admin always belongs to exactly one branch: no "Global" choice.
            if (blank) { blank.hidden = isBranchAdmin; blank.disabled = isBranchAdmin; }
            if (isBranchAdmin && branchSelect.value === '' && real.length) { branchSelect.value = real[0].value; }
            // Actors limited to a single branch (Branch Admin) get it pre-selected.
            if (real.length === 1 && branchSelect.value === '') { branchSelect.value = real[0].value; }
        }

        roleSelect.addEventListener('change', syncBranchRequired);
        syncBranchRequired();
    })();
</script>
@endsection
