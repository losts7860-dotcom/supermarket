<?php
session_start();
include "config.php"; // Ensure this connects to your DB

if(!isset($_SESSION['user']) || !isset($_SESSION['role'])){
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = $_SESSION['role'];
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$message = "";

// ================= ACTION LOGIC =================

// 1. ADD ITEM
if(isset($_POST['add']) && $role=='worker'){
    $name = $conn->real_escape_string($_POST['name']);
    $serial = $conn->real_escape_string($_POST['serial']);
    $price = floatval($_POST['price']);
    $quantity = floatval($_POST['quantity']);
    $unit = $conn->real_escape_string($_POST['unit']);

    $check = $conn->query("SELECT * FROM items WHERE serial='$serial'");
    if($check->num_rows > 0){
        $conn->query("UPDATE items SET quantity=quantity+$quantity, price='$price' WHERE serial='$serial'");
        $message = "<div class='success'>Item exists, quantity updated!</div>";
    } else {
        $conn->query("INSERT INTO items(name,serial,price,quantity,unit) VALUES('$name','$serial','$price','$quantity','$unit')");
        $message = "<div class='success'>New item added successfully!</div>";
    }
}

// 2. SELL ITEM
if(isset($_POST['sell']) && $role=='worker'){
    $id = intval($_POST['item_id']);
    $qty = floatval($_POST['qty']);
    $item = $conn->query("SELECT * FROM items WHERE id=$id")->fetch_assoc();
    
    if($item && $item['quantity'] >= $qty){
        $newQty = $item['quantity'] - $qty;
        $total = $qty * $item['price'];
        $conn->query("UPDATE items SET quantity=$newQty WHERE id=$id");
        $conn->query("INSERT INTO sales(item_id,qty,total,sold_by) VALUES($id,$qty,$total,'$user')");
        $message = "<div class='success'>Sold: $qty {$item['unit']} of {$item['name']} ($$total)</div>";
    } else {
        $message = "<div class='error'>Error: Not enough stock!</div>";
    }
}

// 3. UPDATE ITEM
if(isset($_POST['update']) && $role=='worker'){
    $id = intval($_POST['id']);
    $price = floatval($_POST['price']);
    $quantity = floatval($_POST['quantity']);
    $conn->query("UPDATE items SET price='$price', quantity=quantity+$quantity WHERE id=$id");
    $message = "<div class='success'>Item updated successfully!</div>";
}

// 4. ADMIN BACKUP
if($role=='admin' && isset($_POST['backup_day'])){
    $date = $_POST['backup_date'];
    $sales = $conn->query("SELECT sales.*, items.name, items.unit FROM sales JOIN items ON sales.item_id=items.id WHERE DATE(sale_date)='$date'");
    if($sales->num_rows > 0){
        $file="backup_$date.csv";
        $fp = fopen($file,"w");
        fputcsv($fp,['Item','Qty','Unit','Total','Sold By','Sale Date']);
        while($row=$sales->fetch_assoc()){
            fputcsv($fp,[$row['name'],$row['qty'],$row['unit'],$row['total'],$row['sold_by'],$row['sale_date']]);
        }
        fclose($fp);
        $message = "<div class='success'>Backup file '$file' created in your folder!</div>";
    } else {
        $message = "<div class='error'>No sales found for $date</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Supermarket System</title>
    <style>
        body{margin:0;font-family: 'Segoe UI', Arial; background:#f4f6f9; display:flex;}
        .sidebar{width:220px; height:100vh; background:#2c3e50; color:white; position:fixed;}
        .sidebar h2{text-align:center; padding:20px 0; background:#1a252f; margin:0;}
        .sidebar a{display:block; padding:15px; color:#bdc3c7; text-decoration:none; border-bottom:1px solid #34495e;}
        .sidebar a:hover{background:#34495e; color:white;}
        .container{margin-left:220px; padding:30px; width:100%;}
        .card{background:white; padding:20px; border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.1); margin-bottom:20px;}
        table{width:100%; border-collapse:collapse; margin-top:15px;}
        th,td{border:1px solid #eee; padding:12px; text-align:left;}
        th{background:#f8f9fa;}
        input, select, button{padding:10px; margin:5px 0; border:1px solid #ddd; border-radius:4px; width: 100%; max-width: 400px; display: block;}
        button{cursor:pointer; background:#3498db; color:white; border:none; width: auto; display: inline-block;}
        button:hover{opacity:0.9;}
        .success{background:#d4edda; color:#155724; padding:15px; border-radius:5px; margin-bottom:20px;}
        .error{background:#f8d7da; color:#721c24; padding:15px; border-radius:5px; margin-bottom:20px;}
    </style>
</head>
<body>

<div class="sidebar">
    <h2>POS System</h2>
    <a href="?page=home">🏠 Dashboard</a>
    
    <?php if($role=='worker'){ ?>
        <a href="?page=add">➕ Add Item</a>
        <a href="?page=sell">🛒 Sell Item</a>
        <a href="?page=update">🔄 Update Stock</a>
        <a href="?page=search">🔍 Search</a>
        <a href="?page=today_sold">📄 Today's Sales</a>
    <?php } ?>

    <?php if($role=='admin'){ ?>
        <a href="?page=daily">📅 Daily Report</a>
        <a href="?page=monthly">🗓️ Monthly Report</a>
        <a href="?page=backup">💾 Backup Center</a>
    <?php } ?>
    
    <a href="logout.php" style="color:#e74c3c;">Logout</a>
</div>

<div class="container">
    <?php if($message) echo $message; ?>

    <?php if($page=='home'){ ?>
        <div class="card">
            <h3>Current Inventory</h3>
            <table>
                <tr><th>Name</th><th>Serial</th><th>Price</th><th>Stock</th><th>Unit</th></tr>
                <?php
                $q=$conn->query("SELECT * FROM items ORDER BY name ASC");
                while($row=$q->fetch_assoc()){
                    // FIXED: Removed the extra $ sign from $row['price']
                    echo "<tr>
                            <td>{$row['name']}</td>
                            <td>{$row['serial']}</td>
                            <td>$ {$row['price']}</td>
                            <td>{$row['quantity']}</td>
                            <td>{$row['unit']}</td>
                          </tr>";
                }
                ?>
            </table>
        </div>
    <?php } ?>

    <?php if($page=='add' && $role=='worker'){ ?>
        <div class="card">
            <h3>Add New Product</h3>
            <form method="POST" action="?page=add">
                <input type="text" name="name" placeholder="Item Name" required>
                <input type="text" name="serial" placeholder="Serial/Barcode">
                <input type="number" step="0.01" name="price" placeholder="Price" required>
                <input type="number" step="0.01" name="quantity" placeholder="Initial Stock" required>
                <input type="text" name="unit" value="pcs">
                <button name="add">Save Item</button>
            </form>
        </div>
    <?php } ?>

    <?php if($page=='sell' && $role=='worker'){ ?>
        <div class="card">
            <h3>Process Sale</h3>
            <form method="POST" action="?page=sell">
                <select name="item_id" required>
                    <option value="">Select Product</option>
                    <?php
                    $r=$conn->query("SELECT * FROM items WHERE quantity > 0");
                    while($row=$r->fetch_assoc()){
                        echo "<option value='{$row['id']}'>{$row['name']} (Available: {$row['quantity']})</option>";
                    }
                    ?>
                </select>
                <input type="number" step="0.01" name="qty" placeholder="Quantity to Sell" required>
                <button name="sell" style="background:#27ae60;">Confirm Sale</button>
            </form>
        </div>
    <?php } ?>

    <?php if($page=='update' && $role=='worker'){ ?>
        <div class="card">
            <h3>Update Price/Stock</h3>
            <form method="POST" action="?page=update">
                <select name="id" required>
                    <option value="">Select Item to Update</option>
                    <?php
                    $r=$conn->query("SELECT * FROM items");
                    while($row=$r->fetch_assoc()){
                        echo "<option value='{$row['id']}'>{$row['name']}</option>";
                    }
                    ?>
                </select>
                <input type="number" step="0.01" name="price" placeholder="New Price" required>
                <input type="number" step="0.01" name="quantity" placeholder="Add to Stock (e.g. 10)" required>
                <button name="update">Update Item</button>
            </form>
        </div>
    <?php } ?>

    <?php if($page=='search' && $role=='worker'){ ?>
        <div class="card">
            <h3>Search Inventory</h3>
            <form method="GET">
                <input type="hidden" name="page" value="search">
                <input type="text" name="q" placeholder="Search by name or serial..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                <button type="submit">Search</button>
            </form>
            <?php if(isset($_GET['q'])){
                $sq = $conn->real_escape_string($_GET['q']);
                $res = $conn->query("SELECT * FROM items WHERE name LIKE '%$sq%' OR serial LIKE '%$sq%'");
                echo "<table><tr><th>Name</th><th>Serial</th><th>Price</th><th>Stock</th></tr>";
                while($r = $res->fetch_assoc()){
                    echo "<tr><td>{$r['name']}</td><td>{$r['serial']}</td><td>$ {$r['price']}</td><td>{$r['quantity']}</td></tr>";
                }
                echo "</table>";
            } ?>
        </div>
    <?php } ?>

    <?php if($page=='today_sold' && $role=='worker'){ ?>
        <div class="card">
            <h3>My Sales Today</h3>
            <?php
            $q=$conn->query("SELECT sales.*, items.name FROM sales JOIN items ON sales.item_id=items.id WHERE DATE(sale_date)=CURDATE() AND sold_by='$user'");
            $total = 0;
            echo "<table><tr><th>Item</th><th>Qty</th><th>Total Price</th></tr>";
            while($row=$q->fetch_assoc()){
                $total += $row['total'];
                echo "<tr><td>{$row['name']}</td><td>{$row['qty']}</td><td>$ {$row['total']}</td></tr>";
            }
            echo "</table><h3>Total Sold: $ $total</h3>";
            ?>
        </div>
    <?php } ?>

    <?php if($page=='backup' && $role=='admin'){ ?>
        <div class="card">
            <h3>System Backup Center</h3>
            <p>Export daily sales to a CSV file.</p>
            <form method="POST" action="?page=backup">
                <input type="date" name="backup_date" value="<?php echo date('Y-m-d'); ?>" required>
                <button name="backup_day" style="background:#f39c12;">Generate CSV Backup</button>
            </form>
        </div>
    <?php } ?>

    <?php if(($page=='daily' || $page=='monthly') && $role=='admin'){ ?>
        <div class="card">
            <h3>Sales Report - <?php echo ucfirst($page); ?></h3>
            <?php
            $filter = ($page == 'daily') ? "DATE(sale_date)=CURDATE()" : "MONTH(sale_date)=MONTH(CURDATE()) AND YEAR(sale_date)=YEAR(CURDATE())";
            $q=$conn->query("SELECT sales.*, items.name FROM sales JOIN items ON sales.item_id=items.id WHERE $filter");
            $total = 0;
            echo "<table><tr><th>Item</th><th>Qty</th><th>Total</th><th>Sold By</th><th>Date</th></tr>";
            while($row=$q->fetch_assoc()){
                $total += $row['total'];
                echo "<tr><td>{$row['name']}</td><td>{$row['qty']}</td><td>$ {$row['total']}</td><td>{$row['sold_by']}</td><td>{$row['sale_date']}</td></tr>";
            }
            echo "</table><h2>Total Revenue: $ $total</h2>";
            ?>
        </div>
    <?php } ?>

</div>
</body>
</html>