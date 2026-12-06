<?php
require_once 'inc/config/db.php';
$db = getDBConnection();

// Assign unique IDs to existing rows
mysqli_query($db, 'SET @id = 0');
mysqli_query($db, 'UPDATE erp_item_input SET id = (@id := @id + 1) ORDER BY created_at ASC');

// Add primary key and auto increment
$res = mysqli_query($db, 'ALTER TABLE erp_item_input ADD PRIMARY KEY (id)');
if (!$res) echo "Error adding primary key: " . mysqli_error($db) . "\n";
$res = mysqli_query($db, 'ALTER TABLE erp_item_input MODIFY id int(11) NOT NULL AUTO_INCREMENT');
if (!$res) echo "Error adding auto increment: " . mysqli_error($db) . "\n";

echo "Done.";
