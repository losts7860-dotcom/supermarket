<?php
$conn = new mysqli("localhost","root","","supermarket");

if($conn->connect_error){
 die("Connection failed");
}
?>