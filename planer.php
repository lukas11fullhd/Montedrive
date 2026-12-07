<?php
require_once __DIR__ . '/konekcija.php';

//uzimamo podatke o vozilima koji trebaju planeru (sjedista, koferi, cijena, potrosnja)
$sql = "SELECT vehicle_id, model, fuel_type, seats, luggage, daily_price, consumption FROM vehicle";
$rezultat = mysqli_query($conn, $sql);

//ako upit ne uspije, prekidamo stranicu
if (!$rezultat) {
    die('Greška pri izvršavanju upita: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="me">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planer puta - MonteDrive</title>
    <link rel="stylesheet" href="style.css">
    <script src="planer.js" defer></script>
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
        <h1 id="naslov">Planer puta</h1>
        <p class="uvod">Recite nam ko putuje i kuda. Prikazaćemo samo vozila u koja staju putnici i prtljag, sa ukupnom cijenom puta.</p>

        <form aria-label="Podaci o putu">
            <fieldset>
                <div class="field">
                    <label for="putnika">Broj putnika</label>
                    <input type="number" id="putnika" min="1" max="9" value="2">
                </div>
                <div class="field">
                    <label for="koferi">Broj velikih kofera</label>
                    <input type="number" id="koferi" min="0" max="5" value="1">
                </div>
                <div class="field">
                    <label for="ruta">Ruta (povratno)</label>
                    <select id="ruta">
                        <option value="" selected disabled>Izaberi rutu</option>
                    </select>
                </div>
                <div class="field">
                    <label for="dani">Broj dana najma</label>
                    <input type="number" id="dani" min="1" max="30" value="3">
                </div>
            </fieldset>
            <button class="btn" type="button" id="izracunaj">Prikaži vozila i cijenu</button>
        </form>

        <section id="rezultat" aria-labelledby="naslov-rezultat" style="display: none;">
            <h2 id="naslov-rezultat">Vozila za vaš put</h2>
            <p id="preporuka"></p>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Vozilo</th>
                        <th scope="col">Najam</th>
                        <th scope="col">Gorivo</th>
                        <th scope="col">Putarine</th>
                        <th scope="col">Ukupno</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 MonteDrive rent a car, Podgorica</p>
    </footer>

    <script>
        //niz punimo iz baze preko php-a, da js uvijek radi sa vozilima koja su u bazi
        //json_encode pravi ispravan js string, pa navodnici ili html oznake u nazivu ne mogu pokvariti stranicu
        const VOZILA = [
            <?php while ($red = mysqli_fetch_assoc($rezultat)): ?>
            {id:<?= (int)$red['vehicle_id'] ?>, model:<?= json_encode($red['model']) ?>, gorivo:<?= json_encode($red['fuel_type']) ?>, sjedista:<?= (int)$red['seats'] ?>, koferi:<?= (int)$red['luggage'] ?>, cijena:<?= (float)$red['daily_price'] ?>, potrosnja:<?= (float)$red['consumption'] ?> },
            <?php endwhile; ?>
        ];
    </script>

    <?php
    //oslobadjamo rezultat i zatvaramo konekciju
    mysqli_free_result($rezultat);
    mysqli_close($conn);
    ?>
</body>
</html>
