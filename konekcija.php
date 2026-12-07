<?php
//gasimo automatske izuzetke da bi nase provjere (if (!$conn), if (!$rezultat)) radile i na novijem PHP-u
mysqli_report(MYSQLI_REPORT_OFF);

// WampServer kod mene koristi MySQL na portu 3306, zato je 3306 peti argument
$conn = mysqli_connect('localhost', 'root', '', 'rent_a_car', 3306);

//ako konekcija ne uspije, prekidamo stranicu i ispisujemo gresku
if (!$conn) {
    die('Greška pri povezivanju sa bazom: ' . mysqli_connect_error());
}

//utf8mb4 da bi se slova č, ć, š, ž ispravno upisivala i prikazivala
mysqli_set_charset($conn, 'utf8mb4');
