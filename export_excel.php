<?php
include "config.php";
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

$data = $conn->query("SELECT i.id, i.name, i.serial, i.price, i.quantity, IFNULL(SUM(s.total),0) AS total_sales
FROM items i
LEFT JOIN sales s ON i.id=s.item_id
GROUP BY i.id");

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=supermarket_backup_".date('Y-m-d').".xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "ID\tName\tSerial\tPrice\tQuantity\tTotal Sales\n";

while($row = $data->fetch_assoc()){
    echo $row['id']."\t".$row['name']."\t".$row['serial']."\t".$row['price']."\t".$row['quantity']."\t".$row['total_sales']."\n";
}
exit();
?>