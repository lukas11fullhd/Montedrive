<?php
require_once __DIR__ . '/konekcija.php';

$greske = [];
$uspjeh = '';

//danasnji datum po nasoj vremenskoj zoni, da se ne bi moglo rezervisati unazad
$danas = (new DateTimeImmutable('now', new DateTimeZone('Europe/Podgorica')))->format('Y-m-d');

//vozilo moze stici iz url-a (dugme Rezervisi na pocetnoj ili u planeru)
$vehicle_id = $_GET['vozilo'] ?? '';
$customer_name = '';
$customer_phone = '';
$pickup_date = '';
$return_date = '';

// vozila za select listu, pamtimo ih u niz po id-u
$sql = "SELECT vehicle_id, model, daily_price FROM vehicle ORDER BY model ASC";
$rezultat = mysqli_query($conn, $sql);

if (!$rezultat) {
    die('Greška pri izvršavanju upita: ' . mysqli_error($conn));
}

$vozila = [];
while ($red = mysqli_fetch_assoc($rezultat)) {
    $vozila[$red['vehicle_id']] = $red;
}
mysqli_free_result($rezultat);

//obrada forme kada je poslata
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = $_POST['vehicle_id'] ?? '';
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $pickup_date = $_POST['pickup_date'] ?? '';
    $return_date = $_POST['return_date'] ?? '';

    // 1. Validacija vozila (mora postojati u bazi)
    if (!isset($vozila[$vehicle_id])) {
        $greske[] = 'Izaberite vozilo.';
    }

    // 2. Validacija imena (nije prazno i <= 100 karaktera)
    if ($customer_name === '' || mb_strlen($customer_name) > 100) {
        $greske[] = 'Unesite ime i prezime (do 100 karaktera).';
    }

    // 3. Validacija telefona (samo cifre, razmak i +, od 6 do 30 znakova)
    if (!preg_match('/^[0-9+ ]{6,30}$/', $customer_phone)) {
        $greske[] = 'Unesite ispravan broj telefona (samo cifre, razmak i +).';
    }

    // 4. Validacija datuma (pravi datum, ne u proslosti, vracanje poslije preuzimanja, najvise 30 dana)
    //createFromFormat vraca false za neispravan unos, a format() provjerava da datum postoji (npr. nema 31.02.)
    $od = DateTimeImmutable::createFromFormat('Y-m-d', $pickup_date);
    $do = DateTimeImmutable::createFromFormat('Y-m-d', $return_date);

    if (!$od || !$do || $od->format('Y-m-d') !== $pickup_date || $do->format('Y-m-d') !== $return_date) {
        $greske[] = 'Izaberite ispravan datum preuzimanja i vraćanja.';
    } elseif ($pickup_date < $danas) {
        $greske[] = 'Datum preuzimanja ne može biti u prošlosti.';
    } elseif ($return_date <= $pickup_date) {
        $greske[] = 'Datum vraćanja mora biti poslije datuma preuzimanja.';
    } elseif ($od->diff($do)->days > 30) {
        $greske[] = 'Najam može trajati najviše 30 dana.';
    }

    // 5. Da li je vozilo vec rezervisano u tom periodu
    //periodi se preklapaju ako postojeca rezervacija pocinje prije naseg vracanja i zavrsava poslije naseg preuzimanja
    if (empty($greske)) {
        $sql = "SELECT reservation_id FROM reservation WHERE vehicle_id = ? AND pickup_date < ? AND return_date > ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iss', $vehicle_id, $return_date, $pickup_date);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $greske[] = 'Vozilo je već rezervisano u tom periodu.';
        }
        mysqli_stmt_close($stmt);
    }

    if (empty($greske)) {
        //broj dana racunamo iz razlike datuma, od 7 dana je 15% popusta
        $dani = $od->diff($do)->days;
        $total_price = $vozila[$vehicle_id]['daily_price'] * $dani;
        if ($dani >= 7) {
            $total_price = $total_price * 0.85;
        }

        //upisujemo rezervaciju preko prepared statementa (zastita od sql injection-a)
        $sql = "INSERT INTO reservation (vehicle_id, customer_name, customer_phone, pickup_date, return_date, total_price) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'issssd', $vehicle_id, $customer_name, $customer_phone, $pickup_date, $return_date, $total_price);

        if (mysqli_stmt_execute($stmt)) {
            $uspjeh = "Rezervacija je uspješna! {$vozila[$vehicle_id]['model']}, {$dani} dana, ukupno " . number_format($total_price, 2, '.', '') . " €.";

            //inicijalne varijable resetujemo nakon uspjesnog unosa
            $vehicle_id = '';
            $customer_name = '';
            $customer_phone = '';
            $pickup_date = '';
            $return_date = '';
        } else {
            $greske[] = 'Greška prilikom upisa u bazu: ' . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
    }
}

//konekcija nam vise ne treba, ostatak je samo html
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="me">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rezervacija - MonteDrive</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php">MONTE<span>DRIVE</span></a>
        <nav>
            <ul class="nav-list">
                <li><a href="index.php">Vozila</a></li>
                <li><a href="planer.php">Planer puta</a></li>
                <li><a href="rezervacija.php">Rezervacija</a></li>
                <li><a href="admin.php">Admin</a></li>
            </ul>
        </nav>
    </header>

    <main class="content" aria-labelledby="naslov">
        <h1 id="naslov">Rezervacija vozila</h1>
        <p class="uvod">Cijena se računa automatski. Za 7 i više dana dobijate 15% popusta.</p>

        <?php if (!empty($greske)): ?>
            <div class="greske">
                <ul>
                    <?php foreach ($greske as $greska): ?>
                        <li><?= htmlspecialchars($greska) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($uspjeh !== ''): ?>
            <p class="uspjeh"><?= htmlspecialchars($uspjeh) ?></p>
        <?php endif; ?>

        <?php if (empty($vozila)): ?>
            <p>Trenutno nema vozila za rezervaciju.</p>
        <?php endif; ?>

        <form action="rezervacija.php" method="POST">
            <fieldset>
                <div class="field">
                    <label for="vehicle_id">Vozilo</label>
                    <!-- vozilo koje je stiglo iz url-a ili iz forme ostaje izabrano -->
                    <select id="vehicle_id" name="vehicle_id">
                        <option value="">Izaberi vozilo</option>
                        <?php foreach ($vozila as $id => $vozilo): ?>
                            <option value="<?= (int)$id ?>" <?= (string)$vehicle_id === (string)$id ? 'selected' : '' ?>><?= htmlspecialchars($vozilo['model']) ?> (<?= number_format((float)$vozilo['daily_price'], 2, '.', '') ?> €/dan)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="customer_name">Ime i prezime</label>
                    <input type="text" id="customer_name" name="customer_name" value="<?= htmlspecialchars($customer_name) ?>">
                </div>
                <div class="field">
                    <label for="pickup_date">Datum preuzimanja</label>
                    <input type="date" id="pickup_date" name="pickup_date" min="<?= $danas ?>" value="<?= htmlspecialchars($pickup_date) ?>">
                </div>
                <div class="field">
                    <label for="return_date">Datum vraćanja</label>
                    <input type="date" id="return_date" name="return_date" min="<?= $danas ?>" value="<?= htmlspecialchars($return_date) ?>">
                </div>
                <div class="field">
                    <label for="customer_phone">Telefon</label>
                    <input type="tel" id="customer_phone" name="customer_phone" value="<?= htmlspecialchars($customer_phone) ?>">
                </div>
            </fieldset>
            <button class="btn" type="submit">Rezerviši</button>
        </form>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 MonteDrive rent a car, Podgorica</p>
    </footer>
</body>
</html>
