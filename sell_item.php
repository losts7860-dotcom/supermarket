<?php
session_start();
include "config.php";

// Make sure user is logged in
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$sell_msg = "";

// Handle Sell Item
if(isset($_POST['sell'])){
    $id = $_POST['id'];
    $qty = $_POST['qty'];

    // Get item
    $item_res = $conn->query("SELECT * FROM items WHERE id='$id'");
    if($item_res->num_rows > 0){
        $item = $item_res->fetch_assoc();
        if($item['quantity'] >= $qty){
            $total = $item['price'] * $qty;

            // Update stock
            $conn->query("UPDATE items SET quantity=quantity-$qty WHERE id='$id'");

            // Record sale
            $conn->query("INSERT INTO sales(item_id, qty, total, sold_by) VALUES('$id', '$qty', '$total', '$user')");

            $sell_msg = "Sold $qty of {$item['name']} successfully! Total: $total";
        } else {
            $sell_msg = "Error: Not enough stock available!";
        }
    } else {
        $sell_msg = "Error: Item ID $id not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Sell Item</title>
</head>
<body style="font-family:Arial;background:#f4f6f9;margin:0;padding:20px;">

<div style="max-width:600px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0 3px 10px rgba(0,0,0,0.2);">
    <h2 style="margin-top:0;color:#2c3e50;">Sell Item</h2>

    <?php if($sell_msg){ ?>
        <p style="font-weight:bold;color:<?php echo strpos($sell_msg,'Error')!==false ? 'red':'green'; ?>">
            <?php echo $sell_msg; ?>
        </p>
    <?php } ?>

    <form method="POST" style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
        <div style="display:flex;flex-direction:column;">
            <label style="margin-bottom:5px;font-weight:bold;">Item ID</label>
            <input type="number" name="id" placeholder="Enter item ID" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
        </div>
        <div style="display:flex;flex-direction:column;">
            <label style="margin-bottom:5px;font-weight:bold;">Quantity</label>
            <input type="number" name="qty" placeholder="Enter quantity" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
        </div>
        <div style="grid-column:1 / -1;text-align:right;">
            <button name="sell" style="background:#e67e22;color:white;padding:10px 25px;border:none;border-radius:5px;font-size:16px;cursor:pointer;box-shadow:0 2px 5px rgba(0,0,0,0.2);">
                Sell Item
            </button>
        </div>
    </form>
</div>

</body>
</html>