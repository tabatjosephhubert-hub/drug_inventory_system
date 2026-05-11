<?php 
include 'db.php';

if (isset($_POST['submit'])) {

    $name = $_POST['drug_name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $expiry = $_POST['expiry_date'];

    $image = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];
    $error = $_FILES['image']['error'];

    if ($error !== 0) die("Upload error code: " . $error);

    $allowed = ['jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) die("Only JPG, JPEG, PNG allowed!");

    $uploadDir = __DIR__ . "/uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $newName = time() . "." . $ext;
    $target = $uploadDir . $newName;

    if (move_uploaded_file($tmp, $target)) {
        $stmt = $conn->prepare("INSERT INTO drugs 
        (drug_name, category, quantity, price, expiry_date, image)
        VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssidss", $name, $category, $quantity, $price, $expiry, $newName);
        $stmt->execute();
        header("Location: index.php");
        exit();
    } else {
        die("Failed to upload file.");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Drug — Drug Inventory</title>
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
            --accent: #2563eb;
            --accent-soft: #eff4ff;
            --red: #dc2626;
            --red-soft: #fef2f2;
            --radius: 10px;
            --radius-lg: 14px;
            --shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.04);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ─── SIDEBAR ─── */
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

        /* ─── MAIN ─── */
        .main {
            margin-left: 64px;
            padding: 28px 32px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ─── TOP BAR ─── */
        .topbar {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 28px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px; height: 34px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text-2);
            text-decoration: none;
            transition: all .15s;
            flex-shrink: 0;
        }

        .back-btn:hover { background: var(--surface-2); color: var(--text); }
        .back-btn svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

        .page-title { font-size: 22px; font-weight: 600; letter-spacing: -0.4px; }
        .page-subtitle { font-size: 13px; color: var(--text-3); margin-top: 2px; }

        /* ─── LAYOUT ─── */
        .layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 20px;
            align-items: start;
        }

        /* ─── FORM CARD ─── */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 16px 22px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header svg { width: 15px; height: 15px; stroke: var(--text-3); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        .card-body { padding: 22px; }

        /* ─── FORM FIELDS ─── */
        .field { margin-bottom: 18px; }
        .field:last-child { margin-bottom: 0; }

        .field-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-2);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        label .req { color: var(--red); margin-left: 2px; }

        input[type="text"],
        input[type="number"],
        input[type="date"] {
            width: 100%;
            padding: 10px 13px;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--text);
            background: var(--surface);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
            appearance: none;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        input[type="date"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }

        input[type="text"]::placeholder,
        input[type="number"]::placeholder { color: var(--text-3); }

        /* ─── FILE UPLOAD ─── */
        .upload-zone {
            border: 1.5px dashed var(--border-strong);
            border-radius: var(--radius);
            padding: 28px 20px;
            text-align: center;
            cursor: pointer;
            transition: border-color .15s, background .15s;
            position: relative;
            background: var(--surface-2);
        }

        .upload-zone:hover, .upload-zone.drag-over {
            border-color: var(--accent);
            background: var(--accent-soft);
        }

        .upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        .upload-icon {
            width: 40px; height: 40px;
            margin: 0 auto 10px;
            background: var(--border);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            transition: background .15s;
        }

        .upload-zone:hover .upload-icon { background: rgba(37,99,235,.15); }
        .upload-icon svg { width: 18px; height: 18px; stroke: var(--text-3); fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; transition: stroke .15s; }
        .upload-zone:hover .upload-icon svg { stroke: var(--accent); }

        .upload-title { font-size: 13.5px; font-weight: 500; color: var(--text-2); }
        .upload-sub { font-size: 12px; color: var(--text-3); margin-top: 3px; }

        /* ─── PREVIEW CARD ─── */
        .preview-section {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .preview-img-wrap {
            width: 100%;
            aspect-ratio: 1;
            border-radius: var(--radius);
            overflow: hidden;
            background: var(--surface-2);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .preview-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }

        .preview-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: var(--text-3);
        }

        .preview-placeholder svg { width: 32px; height: 32px; stroke: var(--border-strong); fill: none; stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; }
        .preview-placeholder span { font-size: 12.5px; }

        /* ─── TIPS CARD ─── */
        .tips { display: flex; flex-direction: column; gap: 10px; }

        .tip {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 8px;
            background: var(--surface-2);
            border: 1px solid var(--border);
        }

        .tip-icon { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
        .tip-icon svg { width: 16px; height: 16px; stroke: var(--accent); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .tip-text { font-size: 12.5px; color: var(--text-2); line-height: 1.5; }
        .tip-text strong { color: var(--text); font-weight: 600; }

        /* ─── SUBMIT ─── */
        .form-footer {
            padding: 16px 22px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 22px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
            text-decoration: none;
        }

        .btn-primary:hover { background: #1d4ed8; }
        .btn-primary svg { width: 15px; height: 15px; stroke: white; fill: none; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

        .btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 18px;
            background: var(--surface);
            color: var(--text-2);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all .15s;
        }

        .btn-ghost:hover { background: var(--surface-2); color: var(--text); }

        /* ─── PRICE PREFIX ─── */
        .input-prefix {
            position: relative;
        }

        .input-prefix span {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14px;
            color: var(--text-3);
            pointer-events: none;
            font-family: 'DM Mono', monospace;
        }

        .input-prefix input { padding-left: 26px; }

        @media (max-width: 900px) {
            .layout { grid-template-columns: 1fr; }
            .main { padding: 20px 16px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    
    <a class="nav-icon" href="index.php" title="Inventory">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
    </a>
    <a class="nav-icon active" href="add.php" title="Add Drug">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    </a>
    
    
</nav>

<!-- MAIN -->
<div class="main">

    <!-- TOP BAR -->
    <div class="topbar">
        <a href="index.php" class="back-btn" title="Back to Dashboard">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <div>
            <div class="page-title">Add New Drug</div>
            <div class="page-subtitle">Fill in the details below to add a drug to inventory</div>
        </div>
    </div>

    <!-- GRID LAYOUT -->
    <div class="layout">

        <!-- LEFT: FORM -->
        <form method="POST" enctype="multipart/form-data">
            <div class="card">
                <div class="card-header">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Drug Information
                </div>
                <div class="card-body">

                    <!-- IMAGE UPLOAD -->
                    <div class="field">
                        <label>Drug Image <span class="req">*</span></label>
                        <div class="upload-zone" id="uploadZone">
                            <input type="file" name="image" accept="image/jpeg,image/png" onchange="previewImage(event)" required>
                            <div class="upload-icon">
                                <svg viewBox="0 0 24 24"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/></svg>
                            </div>
                            <div class="upload-title">Click or drag image here</div>
                            <div class="upload-sub">JPG, JPEG or PNG</div>
                        </div>
                    </div>

                    <!-- DRUG NAME -->
                    <div class="field">
                        <label>Drug Name <span class="req">*</span></label>
                        <input type="text" name="drug_name" placeholder="e.g. Amoxicillin 500mg" required>
                    </div>

                    <!-- CATEGORY -->
                    <div class="field">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g. Antibiotic, Analgesic…">
                    </div>

                    <!-- QTY + PRICE ROW -->
                    <div class="field-row">
                        <div class="field">
                            <label>Quantity <span class="req">*</span></label>
                            <input type="number" name="quantity" placeholder="0" min="0" required>
                        </div>
                        <div class="field">
                            <label>Price (₱)</label>
                            <div class="input-prefix">
                                <span>₱</span>
                                <input type="number" name="price" step="0.01" placeholder="0.00" min="0">
                            </div>
                        </div>
                    </div>

                    <!-- EXPIRY DATE -->
                    <div class="field">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date">
                    </div>

                </div>

                <div class="form-footer">
                    <button type="submit" name="submit" class="btn-primary">
                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        Save Drug
                    </button>
                    <a href="index.php" class="btn-ghost">Cancel</a>
                </div>
            </div>
        </form>

        <!-- RIGHT: PREVIEW + TIPS -->
        <div class="preview-section">

            <!-- IMAGE PREVIEW -->
            <div class="card">
                <div class="card-header">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    Image Preview
                </div>
                <div class="card-body">
                    <div class="preview-img-wrap" id="previewWrap">
                        <div class="preview-placeholder" id="placeholder">
                            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <span>No image selected</span>
                        </div>
                        <img id="previewImg" alt="Preview">
                    </div>
                </div>
            </div>

            <!-- TIPS -->
            <div class="card">
                <div class="card-header">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Tips
                </div>
                <div class="card-body">
                    <div class="tips">
                        <div class="tip">
                            <div class="tip-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                            <div class="tip-text"><strong>Low stock alert</strong> triggers when quantity drops to 10 or below.</div>
                        </div>
                        <div class="tip">
                            <div class="tip-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                            <div class="tip-text"><strong>Expiry date</strong> is checked daily — expired drugs are flagged automatically.</div>
                        </div>
                        <div class="tip">
                            <div class="tip-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                            <div class="tip-text"><strong>Images</strong> should be clear and well-lit for easy identification.</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function previewImage(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function() {
        const img = document.getElementById('previewImg');
        const placeholder = document.getElementById('placeholder');
        img.src = reader.result;
        img.style.display = 'block';
        placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
}
</script>

</body>
</html>