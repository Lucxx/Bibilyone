<?php

require 'header.php';
require 'config/db.php';

$recherche = '';
$livres_trouves = [];

if (isset($_GET['q'])) {

    $recherche = $_GET['q'];
    $requete = $pdo->prepare("SELECT * FROM books WHERE title LIKE :mot OR author LIKE :mot");

    $requete->execute(['mot' => '%' . $recherche . '%']);

    $livres_trouves = $requete->fetchAll(PDO::FETCH_ASSOC);
}
