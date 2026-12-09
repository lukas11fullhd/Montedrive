<?php
$dozvoljene_adrese = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $dozvoljene_adrese, true)) {
    http_response_code(403);
    exit('Pristup dozvoljen samo sa localhosta.');
}

require_once __DIR__ . '/konekcija.php';

//poruka o uspjehu ili gresci koju prikazujemo iznad tabela
$poruka = '';

// brisanje rezervacije: admin.php?obrisi_rezervaciju=5
if (isset($_GET['obrisi_rezervaciju'])) {
    $id = (int)$_GET['obrisi_rezervaciju'];
    $stmt = mysqli_prepare($conn, "DELETE FROM reservation WHERE reservation_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    //affected_rows nam kaze da li je nesto stvarno obrisano (npr. rucno upisan nepostojeci id)
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $poruka = 'Rezervacija je obrisana.';
    } else {
        $poruka = 'Rezervacija nije pronađena.';
    }
    mysqli_stmt_close($stmt);
}

// brisanje vozila: admin.php?obrisi_vozilo=3 (brisemo i njegove rezervacije)
if (isset($_GET['obrisi_vozilo'])) {
    $id = (int)$_GET['obrisi_vozilo'];
    //prvo brisemo rezervacije tog vozila, da ne ostanu rezervacije bez vozila
    $stmt = mysqli_prepare($conn, "DELETE FROM reservation WHERE vehicle_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "DELETE FROM vehicle WHERE vehicle_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $poruka = 'Vozilo je obrisano.';
    } else {
        $poruka = 'Vozilo nije pronađeno.';
    }
    mysqli_stmt_close($stmt);
}

// izmjena cijene vozila (mala forma u tabeli salje POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['vehicle_id'] ?? 0);
    $daily_price = $_POST['daily_price'] ?? '';

    if (!is_numeric($daily_price) || (float)$daily_price <= 0) {
        $poruka = 'Cijena mora biti broj veći od nule.';
    } else {
        $cijena = (float)$daily_price;
        $stmt = mysqli_prepare($conn, "UPDATE vehicle SET daily_price = ? WHERE vehicle_id = ?");
        mysqli_stmt_bind_param($stmt, 'di', $cijena, $id);
        mysqli_stmt_execute($stmt);
        //0 izmijenjenih redova znaci da vozilo ne postoji ili je cijena ista kao prije
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $poruka = 'Cijena je izmijenjena.';
        } else {
            $poruka = 'Cijena nije izmijenjena.';
        }
        mysqli_stmt_close($stmt);
    }
}

//citamo vozila i rezervacije za tabele (poslije izmjena, da se vide nove vrijednosti)
$vozila = mysqli_query($conn, "SELECT vehicle_id, model, seats, luggage, daily_price FROM vehicle ORDER BY vehicle_id ASC");
$rezervacije = mysqli_query($conn, "SELECT reservation_id, vehicle_id, customer_name, customer_phone, pickup_date, return_date, total_price FROM reservation ORDER BY pickup_date ASC");

//ako neki od upita ne uspije, prekidamo stranicu
if (!$vozila || !$rezervacije) {
    die('Greška pri izvršavanju upita: ' . mysqli_error($conn));
}

//nazive vozila pamtimo u niz da bi ih prikazali u tabeli rezervacija
$nazivi = [];
$ukupan_prihod = 0;
?>
<!DOCTYPE html>
<html lang="me">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - MonteDrive</title>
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
        <h1 id="naslov">Admin panel</h1>

        <?php if ($poruka !== ''): ?>
            <p class="uspjeh"><?= htmlspecialchars($poruka) ?></p>
        <?php endif; ?>

        <p><a class="btn" href="dodaj.php">+ Novo vozilo</a></p>

        <table>
            <caption>Vozila</caption>
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Model</th>
                    <th scope="col">Sjedišta / koferi</th>
                    <th scope="col">Cijena po danu (€)</th>
                    <th scope="col"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($vozila) === 0): ?>
                    <tr><td colspan="5">Nema vozila u bazi.</td></tr>
                <?php endif; ?>
                <?php while ($red = mysqli_fetch_assoc($vozila)): ?>
                    <?php $nazivi[$red['vehicle_id']] = $red['model']; ?>
                    <tr>
                        <td><?= (int)$red['vehicle_id'] ?></td>
                        <td><?= htmlspecialchars($red['model']) ?></td>
                        <td><?= (int)$red['seats'] ?> / <?= (int)$red['luggage'] ?></td>
                        <td>
                            <!-- svaka cijena ima svoju malu formu, skriveno polje nosi id vozila -->
                            <form class="mala-forma" action="admin.php" method="POST">
                                <input type="hidden" name="vehicle_id" value="<?= (int)$red['vehicle_id'] ?>">
                                <input type="number" aria-label="Cijena za <?= htmlspecialchars($red['model']) ?>" name="daily_price" min="0.01" step="0.01" value="<?= (float)$red['daily_price'] ?>">
                                <button type="submit">Sačuvaj</button>
                            </form>
                        </td>
                        <td><a class="obrisi" href="admin.php?obrisi_vozilo=<?= (int)$red['vehicle_id'] ?>" onclick="return confirm('Obrisati vozilo i njegove rezervacije?')">Obriši</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <table>
            <caption>Rezervacije</caption>
            <thead>
                <tr>
                    <th scope="col">Vozilo</th>
                    <th scope="col">Klijent</th>
                    <th scope="col">Telefon</th>
                    <th scope="col">Od</th>
                    <th scope="col">Do</th>
                    <th scope="col">Iznos</th>
                    <th scope="col"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($rezervacije) === 0): ?>
                    <tr><td colspan="7">Nema rezervacija.</td></tr>
                <?php endif; ?>
                <!-- u petlji sabiramo prihod i ispisujemo naziv vozila iz niza $nazivi -->
                <?php while ($red = mysqli_fetch_assoc($rezervacije)): ?>
                    <?php $ukupan_prihod += $red['total_price']; ?>
                    <tr>
                        <td><?= htmlspecialchars($nazivi[$red['vehicle_id']] ?? '-') ?></td>
                        <td><?= htmlspecialchars($red['customer_name']) ?></td>
                        <td><?= htmlspecialchars($red['customer_phone']) ?></td>
                        <td><?= date('d.m.Y', strtotime($red['pickup_date'])) ?></td>
                        <td><?= date('d.m.Y', strtotime($red['return_date'])) ?></td>
                        <td><?= number_format((float)$red['total_price'], 2, '.', '') ?> &euro;</td>
                        <td><a class="obrisi" href="admin.php?obrisi_rezervaciju=<?= (int)$red['reservation_id'] ?>" onclick="return confirm('Obrisati rezervaciju?')">Obriši</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <p><strong>Ukupan prihod od rezervacija:</strong> <?= number_format($ukupan_prihod, 2, '.', '') ?> &euro;</p>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 MonteDrive rent a car, Podgorica</p>
    </footer>

    <?php
    //oslobadjamo rezultate i zatvaramo konekciju
    mysqli_free_result($vozila);
    mysqli_free_result($rezervacije);
    mysqli_close($conn);
    ?>
</body>
</html>
