<?php
session_start();
include "config.php";

// Redirect to login if not logged in
if(!isset($_SESSION['role'])){
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$user = $_SESSION['user'];

// Handle Add/Update Item (Worker only)
if(isset($_POST['add_item'])){
    $name = $_POST['name'];
    $serial = $_POST['serial'];
    $price = $_POST['price'];
    $qty = $_POST['quantity'];

    $check = $conn->query("SELECT * FROM items WHERE serial='$serial'");
    if($check->num_rows>0){
        $conn->query("UPDATE items SET quantity=quantity+$qty, price='$price' WHERE serial='$serial'");
        $add_msg = "Item updated successfully!";
    } else {
        $conn->query("INSERT INTO items(name, serial, price, quantity) VALUES('$name','$serial','$price','$qty')");
        $add_msg = "Item added successfully!";
    }
}

// Handle Sell Item (Worker only)
if(isset($_POST['sell_item'])){
    $serial = $_POST['sell_serial'];
    $qty = $_POST['sell_quantity'];

    $item_res = $conn->query("SELECT * FROM items WHERE serial='$serial'");
    if($item_res->num_rows>0){
        $item = $item_res->fetch_assoc();
        if($item['quantity'] >= $qty){
            $new_qty = $item['quantity'] - $qty;
            $total = $item['price'] * $qty;

            $conn->query("UPDATE items SET quantity='$new_qty' WHERE serial='$serial'");
            $conn->query("INSERT INTO sales(item_id, qty, total, sold_by) VALUES('{$item['id']}','$qty','$total','$user')");

            $sell_msg = "Sold $qty of {$item['name']} successfully! Total: $total";
        } else {
            $sell_msg = "Error: Not enough stock available!";
        }
    } else {
        $sell_msg = "Error: Item with serial '$serial' not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title><?php echo ucfirst($role); ?> Dashboard</title>
</head>
<body style="margin:0;font-family:Arial;background:#f4f6f9;">

<div style="background:#2c3e50;color:white;padding:15px;position:relative;">
<h2 style="margin:0;"><?php echo ucfirst($role); ?> Dashboard</h2>
<a href="logout.php" style="color:white;text-decoration:none;position:absolute;right:20px;top:15px;background:red;padding:6px 12px;border-radius:5px;">Logout</a>
</div>

<div style="padding:20px;">

<!-- Worker Links -->
<?php if($role=='worker'){ ?>
<div style="margin-bottom:20px; display:flex; gap:15px;">
    <a href="#addItem" style="background:#27ae60;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;box-shadow:0 2px 5px rgba(0,0,0,0.2);font-weight:bold;">Add Item</a>
    <a href="#sellItem" style="background:#e67e22;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;box-shadow:0 2px 5px rgba(0,0,0,0.2);font-weight:bold;">Sell Item</a>
</div>
<?php } ?>

<!-- Admin Excel Export -->
<?php if($role=='admin'){ ?>
<a href="export_excel.php" style="text-decoration:none;background:#8e44ad;color:white;padding:10px 20px;border-radius:5px;box-shadow:0 2px 5px rgba(0,0,0,0.2);margin-bottom:20px;display:inline-block;">Export Backup Excel</a>
<?php } ?>

<!-- Add Item Form -->
<?php if($role=='worker'){ ?>
<div id="addItem" style="background:white;padding:20px;border-radius:10px;box-shadow:0 3px 10px rgba(0,0,0,0.2);max-width:700px;margin-bottom:20px;">
<h3 style="margin-top:0;color:#2c3e50;">Add / Update Item</h3>
<?php if(isset($add_msg)){ ?><p style="color:green;font-weight:bold;"><?php echo $add_msg; ?></p><?php } ?>
<form method="POST" style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Item Name</label>
        <input name="name" placeholder="Enter item name" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Serial</label>
        <input name="serial" placeholder="Enter serial" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Price</label>
        <input name="price" type="number" step="0.01" placeholder="Enter price" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Quantity</label>
        <input name="quantity" type="number" placeholder="Enter quantity" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="grid-column:1 / -1;text-align:right;">
        <button name="add_item" style="background:#27ae60;color:white;padding:10px 25px;border:none;border-radius:5px;font-size:16px;cursor:pointer;box-shadow:0 2px 5px rgba(0,0,0,0.2);">Add / Update Item</button>
    </div>
</form>
</div>
<?php } ?>

<!-- Sell Item Form -->
<?php if($role=='worker'){ ?>
<div id="sellItem" style="background:white;padding:20px;border-radius:10px;box-shadow:0 3px 10px rgba(0,0,0,0.2);max-width:700px;margin-bottom:20px;">
<h3 style="margin-top:0;color:#2c3e50;">Sell Item</h3>
<?php if(isset($sell_msg)){ ?><p style="font-weight:bold;color:<?php echo strpos($sell_msg,'Error')!==false?'red':'green'; ?>"><?php echo $sell_msg; ?></p><?php } ?>
<form method="POST" style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Item Serial</label>
        <input type="text" name="sell_serial" placeholder="Enter item serial" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="display:flex;flex-direction:column;">
        <label style="margin-bottom:5px;font-weight:bold;">Quantity</label>
        <input type="number" name="sell_quantity" placeholder="Enter quantity" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
    </div>
    <div style="grid-column:1 / -1;text-align:right;">
        <button name="sell_item" style="background:#e67e22;color:white;padding:10px 25px;border:none;border-radius:5px;font-size:16px;cursor:pointer;box-shadow:0 2px 5px rgba(0,0,0,0.2);">Sell Item</button>
    </div>
</form>
</div>
<?php } ?>

<!-- Items Table -->
<h3>All Items</h3>
<table style="width:100%;border-collapse:collapse;background:white;box-shadow:0 2px 5px rgba(0,0,0,0.2);margin-bottom:20px;">
<tr style="background:#34495e;color:white;">
<th style="padding:10px;">Name</th>
<th>Serial</th>
<th>Price</th>
<th>Quantity</th>
</tr>
<?php
$res = $conn->query("SELECT * FROM items");
while($row = $res->fetch_assoc()){
    echo "<tr style='text-align:center;border-bottom:1px solid #ddd'>
    <td>{$row['name']}</td>
    <td>{$row['serial']}</td>
    <td>{$row['price']}</td>
    <td>{$row['quantity']}</td>
    </tr>";
}
?>
</table>

<!-- Sales Summary -->
<div style="background:white;padding:20px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.2);width:300px;">
<h3>Sales Summary</h3>
<?php
if($role=='admin'){
    $s = $conn->query("SELECT SUM(total) AS money FROM sales")->fetch_assoc();
    $money = $s['money'] ?? 0;
    echo "<p style='font-size:20px;color:green;'>Total Money Earned: <strong>$money</strong></p>";
}else{
    $s = $conn->query("SELECT SUM(total) AS money FROM sales WHERE sold_by='$user'")->fetch_assoc();
    $money = $s['money'] ?? 0;
    echo "<p style='font-size:20px;color:green;'>Your Money Earned: <strong>$money</strong></p>";
}
?>
</div>

</div>
</body>
</html>