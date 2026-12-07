"use strict";

//km su za jedan smjer iz podgorice, putarina je za putnicko vozilo u jednom smjeru
const RUTE = [
    {naziv:"Podgorica - Budva", km:65, putarina:0 },
    {naziv:"Podgorica - Bar (tunel Sozina)", km:55, putarina:2.5 },
    {naziv:"Podgorica - Kotor", km:90, putarina:0 },
    {naziv:"Podgorica - Kolašin (autoput)", km:75, putarina:3.5 },
    {naziv:"Podgorica - Žabljak", km:125, putarina:0 },
    {naziv:"Podgorica - Dubrovnik", km:160, putarina:0 }
];

//cijene goriva po litru u eurima
const CIJENA_BENZIN = 1.55;
const CIJENA_DIZEL = 1.45;

//punimo select sa rutama
const selectRuta = document.getElementById('ruta');
for (let i = 0; i < RUTE.length; i++){
    const opcija = document.createElement('option');
    opcija.value = i;
    opcija.textContent = RUTE[i].naziv + " (" + RUTE[i].km + " km)";
    selectRuta.append(opcija);
}

//cita formu, filtrira vozila i racuna cijenu puta za svako vozilo
function izracunaj(){
    const putnika = document.getElementById('putnika').value;
    const koferi = document.getElementById('koferi').value;
    const ruta = document.getElementById('ruta').value;
    const dani = document.getElementById('dani').value;

    //provjeravamo unos: putnici, koferi i dani moraju biti cijeli brojevi u dozvoljenim granicama
    if (!Number.isInteger(Number(putnika)) || putnika === "" || Number(putnika) < 1 || Number(putnika) > 9){
        alert("broj putnika mora biti cijeli broj od 1 do 9");
        return;
    }
    if (!Number.isInteger(Number(koferi)) || koferi === "" || Number(koferi) < 0 || Number(koferi) > 5){
        alert("broj kofera mora biti cijeli broj od 0 do 5");
        return;
    }
    if (ruta === ""){
        alert("izaberite rutu");
        return;
    }
    if (!Number.isInteger(Number(dani)) || dani === "" || Number(dani) < 1 || Number(dani) > 30){
        alert("najam mora biti cijeli broj dana, od 1 do 30");
        return;
    }

    //povratno putovanje, zato mnozimo sa 2
    const km = RUTE[ruta].km * 2;
    const putarine = RUTE[ruta].putarina * 2;

    //od 7 dana najma je 15% popusta, isto kao u rezervaciji
    let popust = 1;
    if (Number(dani) >= 7){
        popust = 0.85;
    }

    //ostavljamo samo vozila u koja stanu putnici i koferi
    const odgovarajuca = VOZILA.filter(v => v.sjedista >= Number(putnika) && v.koferi >= Number(koferi));

    //brisemo stare redove tabele i prikazujemo sekciju sa rezultatom
    const tbody = document.querySelector("tbody");
    tbody.textContent = "";
    document.getElementById('rezultat').style.display = "block";

    //ako nijedno vozilo ne odgovara, javljamo poruku i ne crtamo tabelu
    if (odgovarajuca.length === 0){
        document.getElementById('preporuka').textContent = "Nemamo vozilo za toliko putnika i kofera.";
        return;
    }

    //za svako vozilo racunamo najam, gorivo (km * potrosnja / 100 * cijena litra) i ukupno
    for (const vozilo of odgovarajuca){
        let cijenaGoriva = CIJENA_BENZIN;
        if (vozilo.gorivo === "dizel"){
            cijenaGoriva = CIJENA_DIZEL;
        }
        vozilo.najam = vozilo.cijena * Number(dani) * popust;
        vozilo.gorivoTrosak = km * vozilo.potrosnja / 100 * cijenaGoriva;
        vozilo.ukupno = vozilo.najam + vozilo.gorivoTrosak + putarine;
    }

    //najjeftinije vozilo je prvo i njega preporucujemo
    odgovarajuca.sort((a, b) => a.ukupno - b.ukupno);
    const najbolje = odgovarajuca[0];
    document.getElementById('preporuka').textContent = "Preporuka: " + najbolje.model + ", ukupno " + najbolje.ukupno.toFixed(2) + " € za " + RUTE[ruta].naziv + " i nazad (" + km + " km, " + dani + " dana).";

    //pravimo red tabele za svako vozilo, najbolje oznacavamo klasom
    for (const vozilo of odgovarajuca){
        const red = document.createElement('tr');
        if (vozilo === najbolje){
            red.className = "najbolje";
        }

        const tdModel = document.createElement('td');
        const tdNajam = document.createElement('td');
        const tdGorivo = document.createElement('td');
        const tdPutarine = document.createElement('td');
        const tdUkupno = document.createElement('td');
        const tdLink = document.createElement('td');
        const link = document.createElement('a');

        tdModel.textContent = vozilo.model;
        tdNajam.textContent = vozilo.najam.toFixed(2) + " €";
        tdGorivo.textContent = vozilo.gorivoTrosak.toFixed(2) + " €";
        tdPutarine.textContent = putarine.toFixed(2) + " €";
        tdUkupno.textContent = vozilo.ukupno.toFixed(2) + " €";
        link.href = "rezervacija.php?vozilo=" + vozilo.id;
        link.textContent = "Rezerviši";
        tdLink.append(link);

        red.append(tdModel, tdNajam, tdGorivo, tdPutarine, tdUkupno, tdLink);
        tbody.append(red);
    }
}

//racunamo tek kad korisnik klikne dugme
document.getElementById('izracunaj').addEventListener('click', izracunaj);
