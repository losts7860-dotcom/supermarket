<?php
// 1. SYSTEM & STORAGE INITIALIZATION
session_start();
include "config.php"; // Ensure your DB credentials are correct here

if(!isset($_SESSION['user']) || !isset($_SESSION['role'])){
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = $_SESSION['role'];
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$message = "";

// ================= 2. DATABASE ACTION LOGIC =================

// --- ADD NEW PRODUCT (Worker Only) ---
if(isset($_POST['btn_add']) && $role=='worker'){
    $name = $conn->real_escape_string($_POST['name']);
    $serial = $conn->real_escape_string($_POST['serial']);
    $price = floatval($_POST['price']);
    $qty = floatval($_POST['quantity']);
    $unit = $conn->real_escape_string($_POST['unit']);

    $conn->query("INSERT INTO items (name, serial, price, quantity, unit) VALUES ('$name', '$serial', '$price', '$qty', '$unit')");
    $message = "success|Product Created|New item stored in the cloud database.";
}

// --- DELETE PRODUCT (Admin Only) ---
if(isset($_GET['delete_id']) && $role=='admin'){
    $id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM items WHERE id=$id");
    header("Location: ?page=home&msg=deleted");
    exit();
}

// --- AUTOMATIC SALE SYNC ---
if(isset($_POST['btn_sell']) && $role=='worker'){
    $id = intval($_POST['item_id']);
    $qty_to_sell = floatval($_POST['qty']);
    $item = $conn->query("SELECT * FROM items WHERE id=$id")->fetch_assoc();
    
    if($item && $item['quantity'] >= $qty_to_sell){
        $new_qty = $item['quantity'] - $qty_to_sell;
        $total_price = $qty_to_sell * $item['price'];
        $conn->query("UPDATE items SET quantity = $new_qty WHERE id = $id");
        $conn->query("INSERT INTO sales (item_id, qty, total, sold_by) VALUES ($id, $qty_to_sell, $total_price, '$user')");
        $message = "success|Sale Synced|Database adjusted stock automatically.";
    } else {
        $message = "error|Sync Failed|Insufficient stock levels.";
    }
}

// --- DATA MOVEMENT (DOWNLOAD TO PC) ---
if(isset($_POST['btn_backup'])){
    if (ob_get_level()) ob_end_clean();
    $date = $conn->real_escape_string($_POST['backup_date']);
    $sql = "SELECT s.*, i.name FROM sales s JOIN items i ON s.item_id=i.id WHERE DATE(sale_date)='$date'";
    $res = $conn->query($sql);
    if($res->num_rows > 0){
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Report_'.$date.'.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); 
        fputcsv($out, ['Product', 'Qty', 'Total', 'User', 'Time']);
        while($row = $res->fetch_assoc()){ fputcsv($out, [$row['name'], $row['qty'], $row['total'], $row['sold_by'], $row['sale_date']]); }
        fclose($out); exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enterprise POS v5 - Complete</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --dark: #0f172a; --accent: #3b82f6; --ink: #10b981; --danger: #ef4444; }
        body { margin:0; font-family: 'Inter', sans-serif; background: #f8fafc; display: flex; height: 100vh; color: #1e293b; }
        
        .sidebar { width:260px; background: var(--dark); color:white; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 30px; text-align: center; font-size: 1.2rem; font-weight: 800; background: #000; letter-spacing: 2px; }
        .sidebar a { padding:15px 25px; color:#94a3b8; text-decoration:none; display: flex; align-items: center; border-left: 4px solid transparent; transition: 0.2s; }
        .sidebar a:hover, .sidebar a.active { background: #1e293b; color: white; border-left-color: var(--accent); }
        .sidebar i { margin-right: 15px; width: 20px; }

        .main { flex-grow: 1; overflow-y: auto; padding: 40px; }
        .card { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 30px; }

        /* PRESTIGIOUS INK FLOW ANIMATION */
        .sync-animation { display: flex; align-items: center; justify-content: center; margin: 30px 0; }
        .node { text-align: center; width: 100px; }
        .node-circle { width: 50px; height: 50px; background: white; border: 2px solid #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; }
        .pipe { flex-grow: 0.5; max-width: 150px; height: 6px; background: #e2e8f0; border-radius: 3px; position: relative; overflow: hidden; margin: 0 10px; }
        .ink { position: absolute; height: 100%; width: 40%; background: var(--ink); left: -100%; animation: flow 2s infinite linear; }
        @keyframes flow { 0% { left: -100%; } 100% { left: 100%; } }

        /* FORM & TABLE */
        input, select, button { width: 100%; max-width: 400px; padding: 12px; margin: 8px 0; border: 1px solid #e2e8f0; border-radius: 8px; display: block; }
        button { cursor: pointer; background: var(--accent); color: white; border: none; font-weight: 600; width: auto; padding: 12px 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; padding: 12px; border-bottom: 2px solid #f1f5f9; color: #64748b; font-size: 0.8rem; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .badge-stock { padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">PRESTIGE POS</div>
    <a href="?page=home" class="<?= $page=='home'?'active':'' ?>"><i class="fa fa-boxes"></i> Inventory</a>
    <a href="?page=search" class="<?= $page=='search'?'active':'' ?>"><i class="fa fa-search"></i> Search Stock</a>
    
    <?php if($role=='worker'): ?>
        <a href="?page=add" class="<?= $page=='add'?'active':'' ?>"><i class="fa fa-plus-circle"></i> Add Product</a>
        <a href="?page=sell" class="<?= $page=='sell'?'active':'' ?>"><i class="fa fa-cart-shopping"></i> Sell Item</a>
    <?php endif; ?>

    <?php if($role=='admin'): ?>
        <a href="?page=reports" class="<?= $page=='reports'?'active':'' ?>"><i class="fa fa-chart-bar"></i> Sales Reports</a>
        <a href="?page=backup" class="<?= $page=='backup'?'active':'' ?>"><i class="fa fa-cloud-download-alt"></i> Backup to PC</a>
    <?php endif; ?>

    <a href="logout.php" style="color:var(--danger); margin-top: auto;"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

    <?php if($page=='home'): ?>
        <div class="card">
            <h2>Current Cloud Inventory</h2>
            <table>
                <thead><tr><th>Name</th><th>Serial</th><th>Price</th><th>Stock</th><th>Action</th></tr></thead>
                <tbody>
                    <?php $q=$conn->query("SELECT * FROM items ORDER BY name ASC"); 
                    while($r=$q->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td><code><?= $r['serial'] ?></code></td>
                        <td>$<?= number_format($r['price'], 2) ?></td>
                        <td><span class="badge-stock" style="background:<?= $r['quantity']<5?'#fee2e2':'#dcfce7' ?>; color:<?= $r['quantity']<5?'#b91c1c':'#15803d' ?>"><?= $r['quantity'] ?> <?= $r['unit'] ?></span></td>
                        <td>
                            <?php if($role=='admin'): ?>
                                <a href="?delete_id=<?= $r['id'] ?>" style="color:var(--danger)" onclick="return confirm('Delete permanently from cloud?')"><i class="fa fa-trash-can"></i></a>
                            <?php else: ?><i class="fa fa-lock" style="color:#cbd5e1"></i><?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if($page=='search'): ?>
        <div class="card">
            <h2>🔍 Search Database</h2>
            <form method="GET">
                <input type="hidden" name="page" value="search">
                <input type="text" name="q" placeholder="Type Product Name or Serial..." value="<?= $_GET['q']??'' ?>" required>
                <button type="submit">Verify Now</button>
            </form>
            <?php if(isset($_GET['q'])): 
                $s = $conn->real_escape_string($_GET['q']);
                $res = $conn->query("SELECT * FROM items WHERE name LIKE '%$s%' OR serial LIKE '%$s%'");
                if($res->num_rows > 0): ?>
                <table>
                    <tr><th>Name</th><th>Stock</th><th>Price</th></tr>
                    <?php while($r=$res->fetch_assoc()) echo "<tr><td>{$r['name']}</td><td>{$r['quantity']}</td><td>\${$r['price']}</td></tr>"; ?>
                </table>
                <?php else: echo "<p style='color:red; margin-top:20px;'>No product found with that name.</p>"; endif; 
            endif; ?>
        </div>
    <?php endif; ?>

    <?php if($page=='add' && $role=='worker'): ?>
        <div class="card">
            <h2>➕ Register New Product</h2>
            <div class="sync-animation">
                <div class="node"><div class="node-circle"><i class="fa fa-keyboard"></i></div>INPUT</div>
                <div class="pipe"><div class="ink"></div></div>
                <div class="node"><div class="node-circle" style="border-color:var(--ink); color:var(--ink);"><i class="fa fa-database"></i></div>CLOUD</div>
            </div>
            <form method="POST">
                <input type="text" name="name" placeholder="Full Product Name" required>
                <input type="text" name="serial" placeholder="Barcode / Serial">
                <input type="number" step="0.01" name="price" placeholder="Sales Price ($)" required>
                <input type="number" name="quantity" placeholder="Initial Stock Qty" required>
                <input type="text" name="unit" placeholder="Unit (pcs/kg/box)" value="pcs">
                <button name="btn_add">Store in Server</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if($page=='sell' && $role=='worker'): ?>
        <div class="card">
            <h2>🛒 Process Sale (Auto-Sync)</h2>
            <form method="POST">
                <select name="item_id" required>
                    <option value="">-- Choose Item --</option>
                    <?php $q=$conn->query("SELECT * FROM items WHERE quantity > 0");
                    while($r=$q->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['name']} (Stock: {$r['quantity']})</option>"; ?>
                </select>
                <input type="number" name="qty" placeholder="Quantity" required>
                <button name="btn_sell" style="background:var(--ink)">Execute Sale</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if($page=='reports' && $role=='admin'): ?>
        <div class="card">
            <h2>📅 Sales Performance Report</h2>
            <h3>Today's Transactions</h3>
            <table>
                <tr><th>Item</th><th>Qty</th><th>Total</th><th>Sold By</th></tr>
                <?php $q=$conn->query("SELECT s.*, i.name FROM sales s JOIN items i ON s.item_id=i.id WHERE DATE(sale_date)=CURDATE()");
                while($r=$q->fetch_assoc()) echo "<tr><td>{$r['name']}</td><td>{$r['qty']}</td><td>$".number_format($r['total'],2)."</td><td>{$r['sold_by']}</td></tr>"; ?>
            </table>

            <h3 style="margin-top:40px;">Monthly Revenue Summary</h3>
            <table>
                <tr><th>Month</th><th>Total Revenue</th></tr>
                <?php $q=$conn->query("SELECT DATE_FORMAT(sale_date, '%M %Y') as m, SUM(total) as t FROM sales GROUP BY m");
                while($r=$q->fetch_assoc()) echo "<tr><td>{$r['m']}</td><td><strong>$".number_format($r['t'],2)."</strong></td></tr>"; ?>
            </table>
        </div>
    <?php endif; ?>

    <?php if($page=='backup' && $role=='admin'): ?>
        <div class="card">
            <h2>💾 Move Data to Local PC</h2>
            <div class="sync-animation">
                <div class="node"><div class="node-circle" style="color:var(--accent); border-color:var(--accent);"><i class="fa fa-cloud"></i></div>VPS</div>
                <div class="pipe"><div class="ink" style="background:var(--accent);"></div></div>
                <div class="node"><div class="node-circle"><i class="fa fa-file-excel"></i></div>EXCEL</div>
            </div>
            <form method="POST">
                <input type="date" name="backup_date" value="<?= date('Y-m-d') ?>" required>
                <button name="btn_backup" style="background:var(--accent)">Download Report</button>
            </form>
        </div>
    <?php endif; ?>

</div>

<script>
    // POPUP NOTIFICATIONS
    <?php if($message): $p = explode('|', $message); ?>
        Swal.fire({ icon: '<?= $p[0] ?>', title: '<?= $p[1] ?>', text: '<?= $p[2] ?>', confirmButtonColor: '#3b82f6' });
    <?php endif; ?>
</script>
</body>
</html>