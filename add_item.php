<?php
session_start();
include "config.php";

// Make sure the user is logged in
if(!isset($_SESSION['role'])){
    header("Location: login.php");
    exit();
}

// Get user role and username from session
$role = $_SESSION['role'];
$user = $_SESSION['user'];

// Only allow workers or admins to access
if($role != 'worker' && $role != 'admin'){
    echo "You do not have permission to access this page.";
    exit();
}

// Handle Add/Update Item submission
if(isset($_POST['add_item'])){
    $name = $_POST['name'];
    $serial = $_POST['serial'];
    $price = $_POST['price'];
    $qty = $_POST['quantity'];

    // Check if item already exists
    $check = $conn->query("SELECT * FROM items WHERE serial='$serial'");
    if($check->num_rows > 0){
        // Update quantity and price if item exists
        $conn->query("UPDATE items SET quantity = quantity + $qty, price = '$price' WHERE serial='$serial'");
        $message = "Item updated successfully!";
    } else {
        // Insert new item
        $conn->query("INSERT INTO items(name, serial, price, quantity) VALUES('$name','$serial','$price','$qty')");
        $message = "Item added successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add / Update Item</title>
</head>
<body style="font-family:Arial;background:#f4f6f9;margin:0;padding:20px;">

<div style="max-width:700px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0 3px 10px rgba(0,0,0,0.2);">
    <h2 style="margin-top:0;color:#2c3e50;">Add / Update Item</h2>

    <?php if(isset($message)){ ?>
        <p style="color:green;font-weight:bold;"><?php echo $message; ?></p>
    <?php } ?>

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
            <button name="add_item" style="background:#27ae60;color:white;padding:10px 25px;border:none;border-radius:5px;font-size:16px;cursor:pointer;box-shadow:0 2px 5px rgba(0,0,0,0.2);">
                Add / Update Item
            </button>
        </div>
    </form>
</div>

</body>
</html>