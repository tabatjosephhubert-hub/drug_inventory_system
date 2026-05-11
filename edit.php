<?php
include 'db.php';

// GET EXISTING DATA
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM drugs WHERE id=$id");
$row = $result->fetch_assoc();

// UPDATE LOGIC
if (isset($_POST['update'])) {

    $name = $_POST['drug_name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $expiry = $_POST['expiry_date'];

    // DEFAULT IMAGE (keep old if no new upload)
    $image = $row['image'];

    if (!empty($_FILES['image']['name'])) {

        $tmp = $_FILES['image']['tmp_name'];
        $error = $_FILES['image']['error'];

        if ($error === 0) {

            $allowed = ['jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                die("Only JPG, JPEG, PNG allowed!");
            }

            $uploadDir = __DIR__ . "/uploads/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $newName = time() . "." . $ext;
            $target = $uploadDir . $newName;

            if (move_uploaded_file($tmp, $target)) {
                $image = $newName;
            }
        }
    }

    $stmt = $conn->prepare("UPDATE drugs 
        SET drug_name=?, category=?, quantity=?, price=?, expiry_date=?, image=? 
        WHERE id=?");

    $stmt->bind_param("ssidssi", $name, $category, $quantity, $price, $expiry, $image, $id);
    $stmt->execute();

    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Drug</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
/* SAME DESIGN SYSTEM AS ADD.PHP */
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
    --radius: 10px;
    --radius-lg: 14px;
    --shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.04);
}

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
}

/* SIDEBAR (same) */
.sidebar {
    position: fixed;
    width: 64px;
    height: 100vh;
    background: var(--navy);
    padding: 18px 0;
}

.nav-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.5);
    text-decoration: none;
}

/* MAIN */
.main {
    margin-left: 64px;
    padding: 28px 32px;
}

/* TOP BAR */
.topbar {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 28px;
}

.back-btn {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border);
    background: white;
    border-radius: 8px;
    text-decoration: none;
}

.page-title { font-size: 22px; font-weight: 600; }

/* LAYOUT */
.layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 20px;
}

/* CARD */
.card {
    background: white;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
}

.card-header {
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    font-weight: 600;
}

.card-body { padding: 22px; }

/* FIELDS */
.field { margin-bottom: 16px; }

label {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-2);
    display: block;
    margin-bottom: 6px;
}

input {
    width: 100%;
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
}

/* IMAGE */
.preview-img-wrap img {
    width: 100%;
    border-radius: 10px;
}

/* BUTTON */
.btn {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.update-btn {
    background: #27ae60;
    color: white;
}

</style>
</head>

<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <a class="nav-icon" href="index.php">🏠</a>
    <a class="nav-icon" href="add.php">➕</a>
</nav>

<div class="main">

    <div class="topbar">
        <a href="index.php" class="back-btn">←</a>
        <div>
            <div class="page-title">Edit Drug</div>
        </div>
    </div>

    <div class="layout">

        <!-- FORM -->
        <form method="POST" enctype="multipart/form-data">
            <div class="card">
                <div class="card-header">Update Drug Information</div>

                <div class="card-body">

                    <div class="field">
                        <label>Drug Name</label>
                        <input type="text" name="drug_name" value="<?= htmlspecialchars($row['drug_name']) ?>" required>
                    </div>

                    <div class="field">
                        <label>Category</label>
                        <input type="text" name="category" value="<?= htmlspecialchars($row['category']) ?>">
                    </div>

                    <div class="field">
                        <label>Quantity</label>
                        <input type="number" name="quantity" value="<?= $row['quantity'] ?>">
                    </div>

                    <div class="field">
                        <label>Price</label>
                        <input type="number" step="0.01" name="price" value="<?= $row['price'] ?>">
                    </div>

                    <div class="field">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" value="<?= $row['expiry_date'] ?>">
                    </div>

                    <div class="field">
                        <label>Change Image</label>
                        <input type="file" name="image">
                    </div>

                    <button type="submit" name="update" class="btn update-btn">
                        Update Drug
                    </button>

                </div>
            </div>
        </form>

        <!-- PREVIEW -->
        <div class="card">
            <div class="card-header">Current Image</div>
            <div class="card-body">

                <?php if (!empty($row['image'])) { ?>
                    <img src="uploads/<?= $row['image'] ?>" style="width:100%; border-radius:10px;">
                <?php } else { ?>
                    <p>No image found</p>
                <?php } ?>

            </div>
        </div>

    </div>
</div>

</body>
</html>