<?php
include "config.php";

// Get today's total sales once
$salesQuery = $conn->query("
SELECT COALESCE(SUM(total),0) AS total
FROM sales
WHERE DATE(date) = CURDATE()
");

$salesRow = $salesQuery->fetch_assoc();
$totalSales = $salesRow['total'];

// Get all items
$items = $conn->query("SELECT * FROM items");

while($row = $items->fetch_assoc()) {

$itemId = $row['id'];
$name   = $conn->real_escape_string($row['name']);
$price  = $row['price'];
$qty    = $row['quantity'];

$conn->query("
INSERT IGNORE INTO daily_backup
(item_id,item_name,price,quantity,total_sales,backup_date)
VALUES
('$itemId','$name','$price','$qty','$totalSales',CURDATE())
");

}

echo "Daily backup completed successfully.";
?>