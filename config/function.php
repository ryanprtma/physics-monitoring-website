<?php 
include "koneksi.php";
function query($query, array $params = [])
{
	return db_all($query, $params);
}
function registrasi($data)
{
	global $koneksi;
	// strtolower berfungsi untuk memaksa huruf besar menjadi huruf kecil
	// stripslashes berfungsi untuk menghlangkan karakter seperti slash(/) dan sebagainya
	$username = strtolower(stripslashes($data["username"]));
	$password = $data["password"];
	$password2 = $data["password2"];
	// cek username sudah ada atau belum
	if ( db_row("SELECT username FROM tbl_user WHERE username = ?", [$username]) )
	{
		echo "<script>
				alert('username sudah terdaftar');
				</script>";
		return false;
	}
	// cek konfirmasi password
	if ( $password !== $password2 )
	{
		echo "<script>
				alert('Konfirmasi Password Tidak Sesuai');
				</script>";
		return false;
	}
	// enkripsi password (mengamankan pasword)
	$password = password_hash($password, PASSWORD_DEFAULT);
	// tambahkan userbaru kedalam database
	return db_exec("INSERT INTO tbl_user (username, password) VALUES (?, ?)", [$username, $password]);
}
function registrasi1($data)
{
	global $koneksi;
	// strtolower berfungsi untuk memaksa huruf besar menjadi huruf kecil
	// stripslashes berfungsi untuk menghlangkan karakter seperti slash(/) dan sebagainya
	$username = strtolower(stripslashes($data["username"]));
	$password = $data["password"];
	$password2 = $data["password2"];
	// cek username sudah ada atau belum
	if ( db_row("SELECT username FROM tbl_useradmin WHERE username = ?", [$username]) )
	{
		echo "<script>
				alert('username sudah terdaftar');
				</script>";
		return false;
	}
	// cek konfirmasi password
	if ( $password !== $password2 )
	{
		echo "<script>
				alert('Konfirmasi Password Tidak Sesuai');
				</script>";
		return false;
	}
	// enkripsi password (mengamankan pasword)
	$password = password_hash($password, PASSWORD_DEFAULT);
	// tambahkan userbaru kedalam database
	return db_exec("INSERT INTO tbl_useradmin (username, password) VALUES (?, ?)", [$username, $password]);
}
function getcsv($no_of_field_names)
{
	$separate = '';
	// do the action for all field names as field name
	foreach ($no_of_field_names as $field_name)
	{
		if (preg_match('/\\r|\\n|,|"/', $field_name))
		{
			$field_name = '' . str_replace('', $field_name) . '';
		}
		echo $separate . $field_name;
		//sepearte with the comma
		$separate = ',';
	}
	//make new row and line
	echo "\r\n";
}

?>