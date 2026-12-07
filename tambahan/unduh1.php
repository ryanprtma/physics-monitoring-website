<?php
include "../config/koneksi.php";
include "../config/function.php";
date_default_timezone_set('Asia/Jakarta');
	$Tanggal = date("Y-m-d");
	$Waktu = date("H:i:s");
//header("Content-type: application/octet-stream");
header("Content-type: application/vnd.ms-excel");
header("Content-disposition: attachment; filename=Data Sensor Kelembaban $Tanggal.csv");
//select table to export the data
$select_table = db_query("SELECT * FROM tbl_kelembaban ORDER BY id ASC");
$rows = $select_table->fetch();

if ($rows)
{
getcsv(array_keys($rows));
}
while($rows)
{
getcsv($rows);
$rows = $select_table->fetch();
}
?>