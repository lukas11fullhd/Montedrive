<?php
$dozvoljene_adrese = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $dozvoljene_adrese, true)) {
    http_response_code(403);
    exit('Pristup dozvoljen samo sa localhosta.');
}

//niz za greske i poruka o uspjehu, plus prazne vrijednosti polja forme
$greske = [];
$uspjeh = '';

$model = '';
$fuel_type = '';
$transmission = '';
$seats = '';
$luggage = '';
$daily_price = '';
$consumption = '';

//obrada forme kada je poslata, citamo i cistimo unos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $model = trim($_POST['model'] ?? '');
    $fuel_type = $_POST['fuel_type'] ?? '';
    $transmission = $_POST['transmission'] ?? '';
    $seats = trim($_POST['seats'] ?? '');
    $luggage = trim($_POST['luggage'] ?? '');
    $daily_price = trim($_POST['daily_price'] ?? '');
    $consumption = trim($_POST['consumption'] ?? '');

    // 1. Validacija modela (nije prazan i <= 100 karaktera)
    if ($model === '' || mb_strlen($model) > 100) {
        $greske[] = 'Unesite model vozila (do 100 karaktera).';
    }

    // 2. Gorivo i mjenjac moraju biti izabrani iz liste
    if ($fuel_type !== 'benzin' && $fuel_type !== 'dizel') {
        $greske[] = 'Izaberite gorivo.';
    }
    if ($transmission !== 'manuelni' && $transmission !== 'automatik') {
        $greske[] = 'Izaberite mjenjač.';
    }

    // 3. Sjedista (2-9) i koferi (0-10), cijeli brojevi
    if (filter_var($seats, FILTER_VALIDATE_INT) === false || (int)$seats < 2 || (int)$seats > 9) {
        $greske[] = 'Broj sjedišta mora biti od 2 do 9.';
    }
    if (filter_var($luggage, FILTER_VALIDATE_INT) === false || (int)$luggage < 0 || (int)$luggage > 10) {
        $greske[] = 'Broj kofera mora biti cijeli broj od 0 do 10.';
    }

    // 4. Cijena (broj > 0) i potrosnja (od 0 do 30 l/100 km)
    if (!is_numeric($daily_price) || (float)$daily_price <= 0) {
        $greske[] = 'Cijena po danu mora biti broj veći od nule.';
    }
    if (!is_numeric($consumption) || (float)$consumption <= 0 || (float)$consumption > 30) {
        $greske[] = 'Potrošnja mora biti broj veći od nule i najviše 30.';
    }

    //u bazu idemo samo ako nema gresaka
    if (empty($greske)) {
        require_once __DIR__ . '/konekcija.php';

        $sql = "INSERT INTO vehicle (model, fuel_type, transmission, seats, luggage, daily_price, consumption) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        //kastujemo vrijednosti prije bind-a (i = cijeli broj, d = decimalni, s = tekst)
        $seats_val = (int)$seats;
        $luggage_val = (int)$luggage;
        $price_val = (float)$daily_price;
        $consumption_val = (float)$consumption;

        mysqli_stmt_bind_param($stmt, 'sssiidd', $model, $fuel_type, $transmission, $seats_val, $luggage_val, $price_val, $consumption_val);

        if (mysqli_stmt_execute($stmt)) {
            $uspjeh = "Uspješno ste dodali vozilo. ID vozila: " . mysqli_insert_id($conn);

            // Resetovanje polja nakon uspješnog unosa
            $model = '';
            $fuel_type = '';
            $transmission = '';
            $seats = '';
            $luggage = '';
            $daily_price = '';
            $consumption = '';
        } else {
            $greske[] = 'Greška prilikom upisa u bazu: ' . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="me">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodaj vozilo - MonteDrive</title>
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
        <p><a href="admin.php">&larr; Nazad na admin panel</a></p>
        <h1 id="naslov">Novo vozilo</h1>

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

        <form action="dodaj.php" method="POST">
            <fieldset>
                <div class="field">
                    <label for="model">Model</label>
                    <input type="text" id="model" name="model" value="<?= htmlspecialchars($model) ?>">
                </div>
                <div class="field">
                    <label for="daily_price">Cijena po danu (€)</label>
                    <input type="number" id="daily_price" name="daily_price" min="0.01" step="0.01" value="<?= htmlspecialchars($daily_price) ?>">
                </div>
                <div class="field">
                    <label for="fuel_type">Gorivo</label>
                    <select id="fuel_type" name="fuel_type">
                        <option value="" selected disabled>Izaberi gorivo</option>
                        <option value="benzin" <?= $fuel_type === 'benzin' ? 'selected' : '' ?>>Benzin</option>
                        <option value="dizel" <?= $fuel_type === 'dizel' ? 'selected' : '' ?>>Dizel</option>
                    </select>
                </div>
                <div class="field">
                    <label for="transmission">Mjenjač</label>
                    <select id="transmission" name="transmission">
                        <option value="" selected disabled>Izaberi mjenjač</option>
                        <option value="manuelni" <?= $transmission === 'manuelni' ? 'selected' : '' ?>>Manuelni</option>
                        <option value="automatik" <?= $transmission === 'automatik' ? 'selected' : '' ?>>Automatik</option>
                    </select>
                </div>
                <div class="field">
                    <label for="seats">Broj sjedišta</label>
                    <input type="number" id="seats" name="seats" min="2" max="9" value="<?= htmlspecialchars($seats) ?>">
                </div>
                <div class="field">
                    <label for="luggage">Broj velikih kofera</label>
                    <input type="number" id="luggage" name="luggage" min="0" max="10" value="<?= htmlspecialchars($luggage) ?>">
                </div>
                <div class="field">
                    <label for="consumption">Potrošnja (l/100 km)</label>
                    <input type="number" id="consumption" name="consumption" min="0.1" max="30" step="0.1" value="<?= htmlspecialchars($consumption) ?>">
                </div>
            </fieldset>
            <button class="btn" type="submit">Dodaj vozilo</button>
        </form>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 MonteDrive rent a car, Podgorica</p>
    </footer>
</body>
</html>
