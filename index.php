<?php  
include 'db.php';  

$search = "";
if (isset($_GET['search'])) {
    $search = $_GET['search'];
    $stmt = $conn->prepare("SELECT * FROM drugs 
        WHERE drug_name LIKE ? 
        OR category LIKE ?
        ORDER BY id ASC");
    $searchParam = "%$search%";
    $stmt->bind_param("ss", $searchParam, $searchParam);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM drugs ORDER BY id ASC");
}

// Count stats
$all_drugs = $conn->query("SELECT * FROM drugs");
$total = 0; $expired = 0; $low = 0; $ok = 0;
$date_today = date("Y-m-d");
while ($r = $all_drugs->fetch_assoc()) {
    $total++;
    if (!empty($r['expiry_date']) && $r['expiry_date'] < $date_today) $expired++;
    elseif ($r['quantity'] <= 10) $low++;
    else $ok++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Inventory System</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #f0f2f5;
            --surface: #ffffff;
            --surface-2: #f7f8fa;
            --border: #e2e6ed;
            --border-strong: #c8cedb;
            --text: #111827;
            --text-2: #4b5563;
            --text-3: #9ca3af;
            --navy: #1a2744;
            --navy-light: #253460;
            --accent: #2563eb;
            --accent-soft: #eff4ff;
            --green: #16a34a;
            --green-soft: #f0fdf4;
            --amber: #d97706;
            --amber-soft: #fffbeb;
            --red: #dc2626;
            --red-soft: #fef2f2;
            --radius: 10px;
            --radius-lg: 14px;
            --shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.04);
            --shadow-lg: 0 4px 20px rgba(0,0,0,.09);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ─── SIDEBAR NAV ─── */
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            width: 64px;
            height: 100vh;
            background: var(--navy);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 18px 0;
            z-index: 100;
            gap: 6px;
        }

        .sidebar-logo {
            width: 38px; height: 38px;
            background: var(--accent);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 20px;
            flex-shrink: 0;
        }

        .sidebar-logo svg { width: 20px; height: 20px; fill: white; }

        .nav-icon {
            width: 40px; height: 40px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: rgba(255,255,255,0.45);
            cursor: pointer;
            transition: background .15s, color .15s;
            text-decoration: none;
        }

        .nav-icon:hover, .nav-icon.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-icon svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

        /* ─── MAIN LAYOUT ─── */
        .main {
            margin-left: 64px;
            padding: 28px 32px;
            max-width: 1400px;
        }

        /* ─── TOP BAR ─── */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 14px;
        }

        .page-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -0.4px;
        }

        .page-subtitle {
            font-size: 13px;
            color: var(--text-3);
            margin-top: 2px;
        }

        .topbar-actions { display: flex; align-items: center; gap: 10px; }

        /* ─── SEARCH ─── */
        .search-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-wrap svg {
            position: absolute;
            left: 12px;
            width: 15px; height: 15px;
            stroke: var(--text-3);
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            pointer-events: none;
        }

        .search-wrap input {
            padding: 9px 14px 9px 36px;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 13.5px;
            background: var(--surface);
            color: var(--text);
            width: 240px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .search-wrap input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all .15s;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-primary:hover { background: #1d4ed8; }

        .btn-ghost {
            background: var(--surface);
            color: var(--text-2);
            border: 1px solid var(--border);
        }

        .btn-ghost:hover { background: var(--surface-2); }

        .btn svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        /* ─── STAT CARDS ─── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: var(--shadow);
        }

        .stat-icon {
            width: 42px; height: 42px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .stat-icon svg { width: 20px; height: 20px; stroke: currentColor; fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

        .stat-icon.blue { background: var(--accent-soft); color: var(--accent); }
        .stat-icon.green { background: var(--green-soft); color: var(--green); }
        .stat-icon.amber { background: var(--amber-soft); color: var(--amber); }
        .stat-icon.red { background: var(--red-soft); color: var(--red); }

        .stat-num { font-size: 26px; font-weight: 600; line-height: 1; letter-spacing: -0.5px; }
        .stat-label { font-size: 12px; color: var(--text-3); margin-top: 3px; font-weight: 500; text-transform: uppercase; letter-spacing: .5px; }

        /* ─── TABLE CARD ─── */
        .table-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .table-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .table-header-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
        }

        .table-count {
            font-size: 12px;
            color: var(--text-3);
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 2px 10px;
            font-weight: 500;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            border-bottom: 1px solid var(--border);
        }

        th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--text-3);
            text-transform: uppercase;
            letter-spacing: .6px;
            white-space: nowrap;
            background: var(--surface-2);
        }

        td {
            padding: 13px 16px;
            font-size: 13.5px;
            color: var(--text);
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: none; }

        tbody tr { transition: background .1s; }
        tbody tr:hover { background: var(--surface-2); }

        tbody tr.row-expired { background: #fff8f8; }
        tbody tr.row-expired:hover { background: #fef2f2; }
        tbody tr.row-low { background: #fffef5; }
        tbody tr.row-low:hover { background: #fffbeb; }

        /* ─── DRUG IMAGE ─── */
        .drug-thumb {
            width: 44px; height: 44px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border);
            cursor: pointer;
            transition: transform .15s, box-shadow .15s;
            display: block;
        }

        .drug-thumb:hover {
            transform: scale(1.08);
            box-shadow: var(--shadow-lg);
        }

        /* ─── DRUG NAME ─── */
        .drug-name { font-weight: 500; color: var(--text); }
        .drug-id { font-family: 'DM Mono', monospace; font-size: 12px; color: var(--text-3); }

        /* ─── CATEGORY BADGE ─── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            background: var(--accent-soft);
            color: var(--accent);
            border: 1px solid rgba(37,99,235,.15);
        }

        /* ─── QTY ─── */
        .qty-num { font-family: 'DM Mono', monospace; font-size: 14px; font-weight: 500; }

        /* ─── PRICE ─── */
        .price { font-family: 'DM Mono', monospace; font-size: 13.5px; }

        /* ─── STATUS PILLS ─── */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-pill::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .status-ok { background: var(--green-soft); color: var(--green); border: 1px solid rgba(22,163,74,.2); }
        .status-ok::before { background: var(--green); }
        .status-expired { background: var(--red-soft); color: var(--red); border: 1px solid rgba(220,38,38,.2); }
        .status-expired::before { background: var(--red); }
        .status-low { background: var(--amber-soft); color: var(--amber); border: 1px solid rgba(217,119,6,.2); }
        .status-low::before { background: var(--amber); }

        /* ─── ACTIONS ─── */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px; height: 32px;
            border-radius: 7px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text-2);
            text-decoration: none;
            transition: all .15s;
            cursor: pointer;
        }

        .action-btn svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        .action-btn:hover { background: var(--surface-2); border-color: var(--border-strong); color: var(--text); }
        .action-btn.delete:hover { background: var(--red-soft); border-color: rgba(220,38,38,.3); color: var(--red); }

        .actions-cell { display: flex; gap: 6px; align-items: center; }

        /* ─── EMPTY STATE ─── */
        .empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-3);
        }

        .empty svg { width: 40px; height: 40px; stroke: var(--border-strong); fill: none; stroke-width: 1.5; margin-bottom: 12px; stroke-linecap: round; stroke-linejoin: round; }

        /* ─── MODAL ─── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 999;
            background: rgba(10,15,30,0.65);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.open { display: flex; }

        .modal-box {
            position: relative;
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 8px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
            max-width: 420px;
            width: 90%;
        }

        .modal-box img {
            width: 100%;
            border-radius: 8px;
            display: block;
        }

        .modal-close {
            position: absolute;
            top: -14px; right: -14px;
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--surface);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            color: var(--text-2);
            font-size: 16px;
            line-height: 1;
            box-shadow: var(--shadow);
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 900px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .main { padding: 20px 16px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    
    <a class="nav-icon active" href="index.php" title="Inventory">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
    </a>
    <a class="nav-icon" href="add.php" title="Add Drug">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    </a>
    
    
</nav>

<!-- MAIN -->
<div class="main">

    <!-- TOP BAR -->
    <div class="topbar">
        <div>
            <div class="page-title">Drug Inventory ulog/blee System</div>
            <div class="page-subtitle">Manage and monitor your drugs stock</div>
        </div>
        <div class="topbar-actions">
            <!-- SEARCH -->
            <form method="GET" style="display:flex;gap:8px;align-items:center;">
                <div class="search-wrap">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="search" placeholder="Search drugs or category…" value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-ghost">Search</button>
                <?php if (!empty($search)) { ?>
                    <a href="index.php" class="btn btn-ghost">Clear</a>
                <?php } ?>
            </form>
            <a href="add.php" class="btn btn-primary">
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Drug
            </a>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            </div>
            <div>
                <div class="stat-num"><?= $total ?></div>
                <div class="stat-label">Total Drugs</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div>
                <div class="stat-num"><?= $ok ?></div>
                <div class="stat-label">In Stock</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber">
                <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <div>
                <div class="stat-num"><?= $low ?></div>
                <div class="stat-label">Low Stock</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon red">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
            <div>
                <div class="stat-num"><?= $expired ?></div>
                <div class="stat-label">Expired</div>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-card">
        <div class="table-header">
            <span class="table-header-title">All Drugs</span>
            <?php if (!empty($search)) { ?>
                <span class="table-count">Showing results for "<?= htmlspecialchars($search) ?>"</span>
            <?php } ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:52px;">#</th>
                    <th style="width:60px;">Image</th>
                    <th>Drug Name</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th style="width:90px;">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php
$row_count = 0;
while ($row = $result->fetch_assoc()):
    $row_count++;
    $status = "OK";
    $rowClass = "";
    $pillClass = "status-ok";
    $statusLabel = "In Stock";

    if (!empty($row['expiry_date']) && $row['expiry_date'] < $date_today) {
        $status = "Expired"; $rowClass = "row-expired"; $pillClass = "status-expired"; $statusLabel = "Expired";
    } elseif ($row['quantity'] <= 10) {
        $status = "Low Stock"; $rowClass = "row-low"; $pillClass = "status-low"; $statusLabel = "Low Stock";
    }
?>
                <tr class="<?= $rowClass ?>">
                    <td><span class="drug-id"><?= $row['id'] ?></span></td>
                    <td>
                        <img src="uploads/<?= htmlspecialchars($row['image']) ?>"
                             class="drug-thumb"
                             alt="<?= htmlspecialchars($row['drug_name']) ?>"
                             onclick="openModal(this.src)">
                    </td>
                    <td><span class="drug-name"><?= htmlspecialchars($row['drug_name']) ?></span></td>
                    <td><span class="badge"><?= htmlspecialchars($row['category']) ?></span></td>
                    <td><span class="qty-num"><?= $row['quantity'] ?></span></td>
                    <td><span class="price">₱<?= number_format($row['price'], 2) ?></span></td>
                    <td style="color:var(--text-2); font-size:13px;"><?= htmlspecialchars($row['expiry_date']) ?></td>
                    <td><span class="status-pill <?= $pillClass ?>"><?= $statusLabel ?></span></td>
                    <td>
                        <div class="actions-cell">
                            <a href="edit.php?id=<?= $row['id'] ?>" class="action-btn" title="Edit">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <a href="delete.php?id=<?= $row['id'] ?>"
                               class="action-btn delete"
                               title="Delete"
                               onclick="return confirm('Delete <?= htmlspecialchars($row['drug_name']) ?>?')">
                                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                            </a>
                        </div>
                    </td>
                </tr>
<?php endwhile; ?>
<?php if ($row_count === 0): ?>
                <tr>
                    <td colspan="9">
                        <div class="empty">
                            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <div style="font-size:15px;font-weight:500;color:var(--text-2);">No results found</div>
                            <div style="font-size:13px;margin-top:4px;">Try a different search term</div>
                        </div>
                    </td>
                </tr>
<?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- IMAGE MODAL -->
<div id="imageModal" class="modal-overlay" onclick="closeModal(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <span class="modal-close" onclick="closeModal()">&times;</span>
        <img id="modalImg" src="" alt="Drug image">
    </div>
</div>

<script>
function openModal(src) {
    document.getElementById('modalImg').src = src;
    document.getElementById('imageModal').classList.add('open');
}
function closeModal(e) {
    if (!e || e.target === document.getElementById('imageModal')) {
        document.getElementById('imageModal').classList.remove('open');
    }
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>

</body>
</html>