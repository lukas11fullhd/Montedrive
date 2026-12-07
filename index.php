<?php
//ukljucujemo konekciju na bazu (promjenljiva $conn)
require_once __DIR__ . '/konekcija.php';

//uzimamo sva vozila, od najjeftinijeg ka najskupljem
$sql = "SELECT vehicle_id, model, fuel_type, transmission, seats, luggage, daily_price FROM vehicle ORDER BY daily_price ASC";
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
    <title>MonteDrive - Rent a car</title>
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

    <main>
        <section class="hero" aria-labelledby="hero-naslov">
            <p class="before-title">Rent a car Podgorica</p>
            <h1 id="hero-naslov">Znajte cijenu puta prije nego što krenete</h1>
            <p class="hero-description">Unesite koliko vas putuje, koliko kofera nosite i kuda idete. Planer puta predlaže vozilo i računa ukupnu cijenu: najam, gorivo i putarine.</p>
            <a class="btn" href="planer.php">Isplaniraj put</a>
        </section>

        <section class="content" aria-labelledby="naslov-vozila">
            <h2 id="naslov-vozila">Naša vozila</h2>
            <p class="uvod">Za najam od 7 i više dana dobijate 15% popusta.</p>

            <?php if (mysqli_num_rows($rezultat) === 0): ?>
                <p>Trenutno nema vozila u ponudi.</p>
            <?php endif; ?>

            <div class="cards">
                <!-- rezultat je objekat sa pokazivacima na redove, pomocu metode fetch assoc izvlacimo redove i onda ih stampamo -->
                <?php while ($red = mysqli_fetch_assoc($rezultat)): ?>
                    <article class="card" aria-labelledby="vozilo-<?= (int)$red['vehicle_id'] ?>">
                        <h3 id="vozilo-<?= (int)$red['vehicle_id'] ?>"><?= htmlspecialchars($red['model']) ?></h3>
                        <p><?= htmlspecialchars($red['fuel_type']) ?>, <?= htmlspecialchars($red['transmission']) ?></p>
                        <p><?= (int)$red['seats'] ?> sjedišta, <?= (int)$red['luggage'] ?> kofera</p>
                        <p class="cijena"><?= number_format((float)$red['daily_price'], 2, '.', '') ?> &euro; / dan</p>
                        <!-- id vozila saljemo kroz url da bi u rezervaciji bilo odmah izabrano -->
                        <a href="rezervacija.php?vozilo=<?= (int)$red['vehicle_id'] ?>">Rezerviši</a>
                    </article>
                <?php endwhile; ?>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 MonteDrive rent a car, Podgorica</p>
    </footer>

    <?php
    //oslobadjamo rezultat i zatvaramo konekciju
    mysqli_free_result($rezultat);
    mysqli_close($conn);
    ?>
</body>
</html>
