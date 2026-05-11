<?php
include 'db.php';

$id = $_GET['id'];

$conn->query("DELETE FROM drugs WHERE id=$id");

header("Location: index.php");
?>