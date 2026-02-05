<?php
$mysqli = new mysqli("localhost", "root", "", "marketing_db");
if ($mysqli->connect_error) {
    die("Error de conexión: " . $mysqli->connect_error);
}
?>
