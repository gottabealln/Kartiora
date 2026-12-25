<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Users &amp; Password Management â€” Kartiora Super Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/superadmin/assets/superadmin.css?v=20261207b" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .u-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 18px; box-shadow: 0 2px 10px rgba(15,23,42,.03); }
        .u-cat-pill {
            display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px;
            border-radius: 14px; border: 1px solid #E2E8F0; background: #fff;
            color: #334155; text-decoration: none; font-size: 0.85rem; font-weight: 600;
            transition: all .15s ease;
        }
        .u-cat-pill:hover { border-color: #003B95; color: #003B95; }
        .u-cat-pill.active { background: #003B95; border-color: #003B95; color: #fff; box-shadow: 0 6px 16px rgba(0,59,149,.18); }
        .u-cat-pill.active .badge { background: rgba(255,255,255,.22) !important; color: #fff !important; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-xl d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/superadmin/overview" class="btn btn-sm btn-light border rounded-pill px-3">â† Super Admin</a>
            <span class="fw-bold">Users &amp; Password Management</span>
        </div>
        <div class="d-flex gap-2">
            <a href="/accounting/dashboard" class="btn btn-sm btn-outline-primary rounded-pill px-3">Accounting Portal</a>
            <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold text-white" style="background:#FF7A00;" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus-fill me-1"></i>Add User
            </button>
        </div>
    </div>
</header>

<main class="container-xl py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} alert-dismissible fade show rounded-4 small fw-semibold border-0 shadow-sm mb-3">
            {{ $flash['msg'] ?? '' }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Categorised User Tabs -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        @php
            $cats = [
                'accounting'     => ['label' => 'Accounting Staff', 'icon' => 'bi-calculator-fill'],
                'sellers'        => ['label' => 'Sellers (Stores)', 'icon' => 'bi-shop'],
                'channel partners'      => ['label' => 'Channel Partners',        'icon' => 'bi-diagram-3-fill'],
                'reseller_staff' => ['label' => 'Channel Partner Staff',   'icon' => 'bi-person-badge'],
                'buyers'         => ['label' => 'Buyers',           'icon' => 'bi-bag-heart-fill'],
            ];
        @endphp
        @foreach($cats as $key => $meta)
            <a href="/superadmin/users?cat={{ $key }}" class="u-cat-pill {{ $cat === $key ? 'active' : '' }}">
                <i class="bi {{ $meta['icon'] }}"></i>
                <span>{{ $meta['label'] }}</span>
                <span class="badge rounded-pill bg-light text-dark border">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <!-- Search & User Table -->
    <div class="u-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h6 fw-bold mb-0">{{ $cats[$cat]['label'] }} ({{ $counts[$cat] }})</h1>
            <form method="GET" action="/superadmin/users" class="d-flex gap-2">
                <input type="hidden" name="cat" value="{{ $cat }}">
                <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm rounded-pill px-3" placeholder="Search name, email, codeâ€¦">
                <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Category / Role</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php
                            $uEmail = $cat === 'sellers' ? ($u->owner_email ?? $u->contact_email) : ($u->email ?? 'â€”');
                            $uBadge = match($cat) {
                                'accounting'     => ucwords(str_replace('_', ' ', (string) $u->role)),
                                'sellers'        => ($u->subdomain ?? 'store') . ' Â· ' . ucfirst((string) ($u->plan_tier ?? 'starter')),
                                'channel partners'      => ($u->tier_name ?: 'Standalone') . ' Â· ' . ($u->reseller_code ?? ''),
                                'reseller_staff' => $u->role_label ?? 'Staff',
                                'buyers'         => 'Buyer Â· ' . ($u->phone ?: 'No phone'),
                            };
                            $uStatus = $u->status ?? 'active';
                        @endphp
                        <tr>
                            <td class="font-monospace text-muted">#{{ $u->id }}</td>
                            <td class="fw-bold">{{ $u->name }}</td>
                            <td class="font-monospace">{{ $uEmail }}</td>
                            <td><span class="badge rounded-pill bg-light text-dark border">{{ $uBadge }}</span></td>
                            <td><span class="badge rounded-pill bg-{{ $uStatus === 'active' ? 'success' : 'secondary' }}">{{ ucfirst((string) $uStatus) }}</span></td>
                            <td class="text-end text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 me-1"
                                        onclick="openPassModal('{{ $cat }}', {{ $u->id }}, @json($u->name))">
                                    <i class="bi bi-key me-1"></i>Password
                                </button>
                                <form method="POST" action="/superadmin/users/{{ $cat }}/{{ $u->id }}/delete" class="d-inline" onsubmit="return confirm('Permanently remove {{ addslashes($u->name) }}?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No users found in this category.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $users->links() }}</div>
    </div>
</main>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="/superadmin/users/create" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">User Category *</label>
                    <select name="category" id="addUserCat" class="form-select form-select-sm" onchange="toggleAddFields()">
                        <option value="accounting" {{ $cat === 'accounting' ? 'selected' : '' }}>Accounting Staff (Accountant / Manager / Auditor)</option>
                        <option value="sellers" {{ $cat === 'sellers' ? 'selected' : '' }}>Seller (Store Owner)</option>
                        <option value="resellers" {{ $cat === 'resellers' ? 'selected' : '' }}>Channel Partner</option>
                        <option value="buyers" {{ $cat === 'buyers' ? 'selected' : '' }}>Buyer</option>
                    </select>
                </div>
                <div class="mb-2" id="accRoleWrap">
                    <label class="form-label small fw-semibold">Accounting Role *</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="accountant">Accountant (Create/Edit)</option>
                        <option value="accounts_manager">Accounts Manager (Approve &amp; Close Periods)</option>
                        <option value="auditor">Auditor (Read-Only)</option>
                    </select>
                </div>
                <div class="mb-2 d-none" id="rsTierWrap">
                    <label class="form-label small fw-semibold">Channel Partner Tier (optional)</label>
                    <select name="tier_id" class="form-select form-select-sm">
                        <option value="">Standalone (No Hierarchy)</option>
                        @foreach($tiers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Password (6+ chars) *</label><input type="password" name="password" class="form-control form-control-sm" minlength="6" required></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="changePassForm" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-key-fill text-primary me-2"></i>Change Password â€” <span id="cpUserName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">New Password (min 6 characters) *</label>
                <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required placeholder="Enter new password">
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">Update Password</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleAddFields() {
    const v = document.getElementById('addUserCat').value;
    document.getElementById('accRoleWrap').classList.toggle('d-none', v !== 'accounting');
    document.getElementById('rsTierWrap').classList.toggle('d-none', v !== 'resellers');
}
toggleAddFields();

function openPassModal(cat, id, name) {
    document.getElementById('cpUserName').textContent = name;
    document.getElementById('changePassForm').action = `/superadmin/users/${cat}/${id}/password`;
    new bootstrap.Modal(document.getElementById('changePassModal')).show();
}
</script>
</body>
</html>
