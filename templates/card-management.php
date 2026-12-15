<?php
declare(strict_types=1);

$filters = $filters ?? ['type' => 'all', 'status' => 'all', 'status_2' => 'all', 'department' => '', 'search' => ''];
$displayRecords = $displayRecords ?? [];
$summary = $summary ?? ['total' => 0, 'students' => 0, 'staff' => 0, 'submitted' => 0, 'rejected' => 0, 'approved' => 0, 'pending' => 0];
$departments = $departments ?? [];
$perPage = $perPage ?? 25;
$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$totalRecords = $totalRecords ?? 0;
$pageOffset = $pageOffset ?? 0;
$message = $message ?? null;

$typeOptions = [
    'all' => 'Staff and Students',
    'student' => 'Students',
    'staff' => 'Staff',
];
$statusOptions = [
    'all' => 'Any Status',
    'rejected' => 'Rejected',
    'pending' => 'Pending',
    'approved' => 'Approved',
    'submitted' => 'Submitted',
    'not_submitted' => 'Not Submitted',
    'printed' => 'Printed',
    'not_printed' => 'Not Printed',
];
$perPageOptions = [25, 50, 75, 100];

$cardLink = static function (array $overrides = []) use ($filters, $perPage): string {
    return 'index.php?' . report_query_string($filters, array_merge([
        'action' => 'card-management',
        'per_page' => (string) $perPage,
    ], $overrides));
};
$pageLink = static function (int $page) use ($cardLink): string {
    return $cardLink(['page' => (string) $page]);
};
$formatDateTime = static function ($value): string {
    $value = trim((string) $value);

    if ($value === '') {
        return 'N/A';
    }

    try {
        return (new DateTimeImmutable($value))->format('M j, Y g:i A');
    } catch (Throwable) {
        return $value;
    }
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Card Management - <?= htmlspecialchars($config['app']['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --app-bg: #f4f7fb;
            --sidebar-bg: #101828;
            --sidebar-muted: #98a2b3;
            --brand-blue: #2563eb;
            --brand-green: #16a34a;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(37, 99, 235, .12), transparent 30%),
                linear-gradient(180deg, #f8fbff 0%, var(--app-bg) 100%);
            color: #0f172a;
        }

        .app-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 282px minmax(0, 1fr);
        }

        .sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            background: var(--sidebar-bg);
            color: #fff;
            padding: 22px 18px;
            display: flex;
            flex-direction: column;
        }

        .brand-box {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--brand-blue), var(--brand-green));
            font-weight: 800;
        }

        .sidebar .nav-link {
            color: #d0d5dd;
            border-radius: 12px;
            padding: 10px 12px;
            font-weight: 700;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, .12);
        }

        .sidebar-label {
            color: var(--sidebar-muted);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .sidebar-account {
            margin-top: auto;
        }

        .main-content {
            padding: 24px;
        }

        .top-header,
        .soft-card,
        .filter-card,
        .records-card {
            border: 1px solid rgba(228, 231, 236, .9);
            box-shadow: 0 18px 45px rgba(15, 23, 42, .07);
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(16px);
        }

        .header-icon {
            width: 52px;
            height: 52px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            color: #fff;
            background: linear-gradient(135deg, var(--brand-blue), var(--brand-green));
            font-size: 1.35rem;
        }

        .stat-card {
            border: 0;
            overflow: hidden;
            box-shadow: 0 14px 32px rgba(15, 23, 42, .07);
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            font-size: 1.25rem;
        }

        .table th {
            white-space: nowrap;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .form-control,
        .form-select,
        .btn {
            border-radius: 12px;
        }

        .reason-cell {
            max-width: 260px;
            white-space: normal;
            word-break: break-word;
        }

        .preset-chip {
            border-radius: 999px;
            font-size: .78rem;
        }

        @media (max-width: 991.98px) {
            .app-shell {
                display: block;
            }

            .sidebar {
                position: static;
                height: auto;
                border-radius: 0 0 24px 24px;
            }

            .main-content {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="brand-box">JS</div>
            <div>
                <p class="sidebar-label mb-1">JoSTUM</p>
                <h1 class="h5 mb-0">Report Centre</h1>
            </div>
        </div>

        <div class="mb-4">
            <p class="sidebar-label mb-2">Record Types</p>
            <nav class="nav flex-column gap-1">
                <a class="nav-link" href="index.php?type=all"><i class="bi bi-collection me-2"></i>Staff and Students</a>
                <a class="nav-link" href="index.php?type=student"><i class="bi bi-mortarboard me-2"></i>Students</a>
                <a class="nav-link" href="index.php?type=staff"><i class="bi bi-person-badge me-2"></i>Staff</a>
            </nav>
        </div>

        <div class="mb-4">
            <p class="sidebar-label mb-2">Tools</p>
            <nav class="nav flex-column gap-1">
                <a class="nav-link active" href="index.php?action=card-management">
                    <i class="bi bi-credit-card-2-back me-2"></i>Card Management
                </a>
                <a class="nav-link" href="index.php?action=send-mail">
                    <i class="bi bi-envelope-paper me-2"></i>Send Mail
                </a>
                <a class="nav-link" href="index.php?action=mail-records">
                    <i class="bi bi-inboxes me-2"></i>Mail Records
                </a>
                <a class="nav-link" href="index.php?action=mail-records&mail_type=rejected&record_type=student&mail_status=sent">
                    <i class="bi bi-x-circle me-2"></i>Rejected Students
                </a>
                <a class="nav-link" href="index.php?action=mail-records&mail_type=rejected&record_type=staff&mail_status=sent">
                    <i class="bi bi-x-circle me-2"></i>Rejected Staff
                </a>
                <a class="nav-link" href="index.php?action=mail-records&mail_type=printed&record_type=student&mail_status=sent">
                    <i class="bi bi-check2-circle me-2"></i>Printed Students
                </a>
                <a class="nav-link" href="index.php?action=mail-records&mail_type=printed&record_type=staff&mail_status=sent">
                    <i class="bi bi-check2-circle me-2"></i>Printed Staff
                </a>
            </nav>
        </div>

        <div class="sidebar-account">
            <div class="rounded-4 p-3 mb-3" style="background: rgba(255,255,255,.09);">
                <p class="sidebar-label mb-1">Signed In</p>
                <p class="fw-bold mb-0 text-truncate"><?= htmlspecialchars((string) ($user['name'] ?? 'Admin')) ?></p>
                <p class="small mb-0 text-white-50 text-truncate"><?= htmlspecialchars((string) ($user['role'] ?? '')) ?></p>
            </div>

            <form method="post" class="d-grid">
                <input type="hidden" name="action" value="logout">
                <button class="btn btn-outline-light" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="card top-header rounded-4 mb-4">
            <div class="card-body p-4 d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <span class="header-icon"><i class="bi bi-credit-card-2-back"></i></span>
                    <div>
                        <p class="text-uppercase small fw-bold text-primary mb-1"><?= htmlspecialchars($config['app']['university_name']) ?></p>
                        <h2 class="h3 fw-bold mb-1">Card Management</h2>
                        <p class="text-secondary mb-0">Reject or unreject student and staff ID cards. Unrejecting clears <code>card_request_rejected_at</code> and <code>card_request_rejection_reason</code> and sets <code>is_submitted = 1</code>.</p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn <?= $filters['type'] === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= htmlspecialchars($cardLink(['type' => 'all', 'page' => '1'])) ?>">
                        <i class="bi bi-collection me-1"></i>All Tables
                    </a>
                    <a class="btn <?= $filters['type'] === 'student' ? 'btn-success' : 'btn-outline-secondary' ?>" href="<?= htmlspecialchars($cardLink(['type' => 'student', 'page' => '1'])) ?>">
                        <i class="bi bi-mortarboard me-1"></i>Students
                    </a>
                    <a class="btn <?= $filters['type'] === 'staff' ? 'btn-info text-white' : 'btn-outline-secondary' ?>" href="<?= htmlspecialchars($cardLink(['type' => 'staff', 'page' => '1'])) ?>">
                        <i class="bi bi-person-badge me-1"></i>Staff
                    </a>
                </div>
            </div>
        </header>

        <?php if (is_array($message) && ! empty($message['text'])): ?>
            <div class="alert alert-<?= htmlspecialchars((string) ($message['type'] ?? 'info')) ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
                <i class="bi <?= ($message['type'] ?? '') === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
                <?= htmlspecialchars((string) $message['text']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <section class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card stat-card rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-secondary small fw-semibold mb-1">Matching Records</p>
                            <h3 class="h4 fw-bold mb-0"><?= number_format((int) ($summary['total'] ?? 0)) ?></h3>
                        </div>
                        <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-table"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stat-card rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-secondary small fw-semibold mb-1">Rejected Cards</p>
                            <h3 class="h4 fw-bold text-danger mb-0"><?= number_format((int) ($summary['rejected'] ?? 0)) ?></h3>
                        </div>
                        <span class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-circle"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stat-card rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-secondary small fw-semibold mb-1">Submitted</p>
                            <h3 class="h4 fw-bold text-success mb-0"><?= number_format((int) ($summary['submitted'] ?? 0)) ?></h3>
                        </div>
                        <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-send-check"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stat-card rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-secondary small fw-semibold mb-1">Approved</p>
                            <h3 class="h4 fw-bold text-primary mb-0"><?= number_format((int) ($summary['approved'] ?? 0)) ?></h3>
                        </div>
                        <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-check-circle"></i></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card filter-card rounded-4 mb-4">
            <div class="card-body p-4">
                <form method="get" action="index.php" class="row g-3 align-items-end">
                    <input type="hidden" name="action" value="card-management">

                    <div class="col-md-6 col-xl-2">
                        <label class="form-label small fw-bold text-secondary" for="cm-type">Table</label>
                        <select class="form-select" id="cm-type" name="type">
                            <?php foreach ($typeOptions as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 col-xl-2">
                        <label class="form-label small fw-bold text-secondary" for="cm-status">Status</label>
                        <select class="form-select" id="cm-status" name="status">
                            <?php foreach ($statusOptions as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 col-xl-2">
                        <label class="form-label small fw-bold text-secondary" for="cm-department">Department</label>
                        <select class="form-select" id="cm-department" name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $department): ?>
                                <option value="<?= htmlspecialchars($department) ?>" <?= ($filters['department'] ?? '') === $department ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($department) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 col-xl-3">
                        <label class="form-label small fw-bold text-secondary" for="cm-search">Search</label>
                        <input
                            class="form-control"
                            id="cm-search"
                            type="search"
                            name="search"
                            value="<?= htmlspecialchars((string) ($filters['search'] ?? '')) ?>"
                            placeholder="Name, Matric / PF No, Ref, Email..."
                        >
                    </div>

                    <div class="col-md-4 col-xl-1">
                        <label class="form-label small fw-bold text-secondary" for="cm-per-page">Rows</label>
                        <select class="form-select" id="cm-per-page" name="per_page">
                            <?php foreach ($perPageOptions as $option): ?>
                                <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-8 col-xl-2 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                        <a class="btn btn-outline-secondary" href="index.php?action=card-management">Reset</a>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                    <span class="small fw-semibold text-secondary align-self-center me-1">Quick views:</span>
                    <a class="btn btn-sm <?= $filters['status'] === 'all' ? 'btn-dark' : 'btn-outline-secondary' ?>" href="<?= htmlspecialchars($cardLink(['status' => 'all', 'page' => '1'])) ?>">All Cards</a>
                    <a class="btn btn-sm <?= $filters['status'] === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>" href="<?= htmlspecialchars($cardLink(['status' => 'rejected', 'page' => '1'])) ?>">Rejected Only</a>
                    <a class="btn btn-sm <?= $filters['status'] === 'pending' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= htmlspecialchars($cardLink(['status' => 'pending', 'page' => '1'])) ?>">Pending Only</a>
                    <a class="btn btn-sm <?= $filters['status'] === 'approved' ? 'btn-success' : 'btn-outline-success' ?>" href="<?= htmlspecialchars($cardLink(['status' => 'approved', 'page' => '1'])) ?>">Approved Only</a>
                </div>
            </div>
        </section>

        <section class="card records-card rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                    <div>
                        <h3 class="h5 fw-bold mb-1">Student &amp; Staff Cards</h3>
                        <p class="text-secondary small mb-0">
                            Showing <?= $totalRecords === 0 ? 0 : number_format($pageOffset + 1) ?>–<?= number_format(min($totalRecords, $pageOffset + count($displayRecords))) ?> of <?= number_format($totalRecords) ?> records.
                        </p>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Card management pagination">
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars($pageLink(max(1, $currentPage - 1))) ?>">Previous</a>
                                </li>
                                <?php
                                    $startPage = max(1, $currentPage - 2);
                                    $endPage = min($totalPages, $currentPage + 2);
                                ?>
                                <?php for ($page = $startPage; $page <= $endPage; $page++): ?>
                                    <li class="page-item <?= $currentPage === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= htmlspecialchars($pageLink($page)) ?>"><?= $page ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars($pageLink(min($totalPages, $currentPage + 1))) ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>

                <?php if ($displayRecords === []): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox fs-1 text-secondary d-block mb-2"></i>
                        <p class="fw-semibold mb-1">No matching card records found.</p>
                        <p class="text-secondary small mb-0">Try clearing or adjusting your search and filter criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th>Table</th>
                                <th>Identifier</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Rejected At</th>
                                <th>Rejection Reason</th>
                                <th class="text-end">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($displayRecords as $record): ?>
                                <?php
                                    $rawStatus = strtolower(trim((string) ($record['card_request_status'] ?? '')));
                                    $displayStatus = $rawStatus !== '' ? $rawStatus : 'pending';
                                    $statusBadge = $displayStatus === 'approved'
                                        ? 'text-bg-success'
                                        : ($displayStatus === 'rejected' ? 'text-bg-danger' : 'text-bg-secondary');
                                    $isRejected = $rawStatus === 'rejected'
                                        || trim((string) ($record['card_request_rejected_at'] ?? '')) !== ''
                                        || trim((string) ($record['card_request_rejection_reason'] ?? '')) !== '';
                                    $recordType = (string) $record['record_type'];
                                    $recordId = (int) $record['id'];
                                    $recordName = (string) ($record['full_name'] ?: 'N/A');
                                    $recordIdentifier = (string) ($record['primary_identifier'] ?: 'N/A');
                                    $existingReason = (string) ($record['card_request_rejection_reason'] ?? '');
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= $recordType === 'staff' ? 'text-bg-primary' : 'text-bg-success' ?>">
                                            <?= htmlspecialchars(ucfirst($recordType)) ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-nowrap"><?= htmlspecialchars($recordIdentifier) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($recordName) ?></div>
                                        <?php if (trim((string) ($record['email'] ?? '')) !== ''): ?>
                                            <div class="small text-secondary"><?= htmlspecialchars((string) $record['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($record['department'] ?: 'N/A')) ?></td>
                                    <td>
                                        <span class="badge <?= $statusBadge ?>">
                                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $displayStatus))) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= (int) ($record['is_submitted'] ?? 0) === 1
                                            ? '<span class="badge text-bg-success">Yes (1)</span>'
                                            : '<span class="badge text-bg-warning">No (0)</span>' ?>
                                    </td>
                                    <td class="text-secondary small text-nowrap">
                                        <?= htmlspecialchars($formatDateTime($record['card_request_rejected_at'] ?? '')) ?>
                                    </td>
                                    <td class="reason-cell small text-secondary">
                                        <?= $existingReason !== '' ? htmlspecialchars($existingReason) : '<span class="text-muted">—</span>' ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <?php if ($isRejected): ?>
                                                <form method="post" action="<?= htmlspecialchars($cardLink(['page' => (string) $currentPage])) ?>" class="d-inline" onsubmit="return confirm('Unreject <?= htmlspecialchars(addslashes($recordName)) ?>? This will clear card_request_rejected_at &amp; card_request_rejection_reason and set is_submitted = 1.');">
                                                    <input type="hidden" name="action" value="card-management">
                                                    <input type="hidden" name="card_action" value="unreject">
                                                    <input type="hidden" name="record_type" value="<?= htmlspecialchars($recordType) ?>">
                                                    <input type="hidden" name="record_id" value="<?= $recordId ?>">
                                                    <input type="hidden" name="type" value="<?= htmlspecialchars((string) $filters['type']) ?>">
                                                    <input type="hidden" name="status" value="<?= htmlspecialchars((string) $filters['status']) ?>">
                                                    <input type="hidden" name="department" value="<?= htmlspecialchars((string) ($filters['department'] ?? '')) ?>">
                                                    <input type="hidden" name="search" value="<?= htmlspecialchars((string) ($filters['search'] ?? '')) ?>">
                                                    <input type="hidden" name="per_page" value="<?= $perPage ?>">
                                                    <input type="hidden" name="page" value="<?= $currentPage ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Unreject
                                                    </button>
                                                </form>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger js-open-reject-modal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#rejectCardModal"
                                                    data-record-type="<?= htmlspecialchars($recordType) ?>"
                                                    data-record-id="<?= $recordId ?>"
                                                    data-record-name="<?= htmlspecialchars($recordName) ?>"
                                                    data-record-identifier="<?= htmlspecialchars($recordIdentifier) ?>"
                                                    data-existing-reason="<?= htmlspecialchars($existingReason) ?>"
                                                    title="Update rejection reason"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                            <?php else: ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-danger js-open-reject-modal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#rejectCardModal"
                                                    data-record-type="<?= htmlspecialchars($recordType) ?>"
                                                    data-record-id="<?= $recordId ?>"
                                                    data-record-name="<?= htmlspecialchars($recordName) ?>"
                                                    data-record-identifier="<?= htmlspecialchars($recordIdentifier) ?>"
                                                    data-existing-reason=""
                                                >
                                                    <i class="bi bi-x-circle me-1"></i>Reject
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<!-- Reject Card Modal -->
<div class="modal fade" id="rejectCardModal" tabindex="-1" aria-labelledby="rejectCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= htmlspecialchars($cardLink(['page' => (string) $currentPage])) ?>" class="modal-content rounded-4 border-0 shadow">
            <input type="hidden" name="action" value="card-management">
            <input type="hidden" name="card_action" value="reject">
            <input type="hidden" name="record_type" id="modal-record-type" value="">
            <input type="hidden" name="record_id" id="modal-record-id" value="">
            <input type="hidden" name="type" value="<?= htmlspecialchars((string) $filters['type']) ?>">
            <input type="hidden" name="status" value="<?= htmlspecialchars((string) $filters['status']) ?>">
            <input type="hidden" name="department" value="<?= htmlspecialchars((string) ($filters['department'] ?? '')) ?>">
            <input type="hidden" name="search" value="<?= htmlspecialchars((string) ($filters['search'] ?? '')) ?>">
            <input type="hidden" name="per_page" value="<?= $perPage ?>">
            <input type="hidden" name="page" value="<?= $currentPage ?>">

            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="rejectCardModalLabel">
                    <i class="bi bi-x-circle me-2"></i>Reject ID Card
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="rounded-3 bg-light p-3 mb-3">
                    <div class="small text-secondary text-uppercase fw-bold" id="modal-record-table-label">Record</div>
                    <div class="fw-bold" id="modal-record-name"></div>
                    <div class="small text-secondary" id="modal-record-identifier"></div>
                </div>

                <div class="mb-3">
                    <label for="modal-rejection-reason" class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea
                        class="form-control"
                        id="modal-rejection-reason"
                        name="rejection_reason"
                        rows="3"
                        required
                        placeholder="Enter reason for rejecting this card..."
                    ></textarea>
                </div>

                <div>
                    <div class="small text-secondary fw-semibold mb-2">Quick reasons:</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary preset-chip js-reason-preset" data-reason="Use a plain background to take your passport photo">Plain background passport</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary preset-chip js-reason-preset" data-reason="Please retake passport photo">Retake passport</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary preset-chip js-reason-preset" data-reason="Upload a proper signature">Upload proper signature</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary preset-chip js-reason-preset" data-reason="Incorrect personal or department details">Incorrect details</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Confirm Reject</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeInput = document.getElementById('modal-record-type');
    const idInput = document.getElementById('modal-record-id');
    const tableLabel = document.getElementById('modal-record-table-label');
    const nameEl = document.getElementById('modal-record-name');
    const identifierEl = document.getElementById('modal-record-identifier');
    const reasonTextarea = document.getElementById('modal-rejection-reason');

    document.querySelectorAll('.js-open-reject-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            const recordType = this.getAttribute('data-record-type') || '';
            typeInput.value = recordType;
            idInput.value = this.getAttribute('data-record-id') || '';
            tableLabel.textContent = (recordType ? recordType.toUpperCase() : 'RECORD') + ' TABLE';
            nameEl.textContent = this.getAttribute('data-record-name') || 'N/A';
            identifierEl.textContent = this.getAttribute('data-record-identifier') || 'N/A';
            reasonTextarea.value = this.getAttribute('data-existing-reason') || '';
            setTimeout(function () { reasonTextarea.focus(); }, 200);
        });
    });

    document.querySelectorAll('.js-reason-preset').forEach(function (chip) {
        chip.addEventListener('click', function () {
            reasonTextarea.value = this.getAttribute('data-reason') || '';
            reasonTextarea.focus();
        });
    });
});
</script>
</body>
</html>
