<?php
require_once("connexion.php");
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_client = htmlspecialchars(trim($_POST['nom_client']));
    $produit = htmlspecialchars(trim($_POST['produit']));
    $quantite = intval($_POST['quantite']);
    $prix_unitaire = floatval($_POST['prix_unitaire']);
    
    if (!empty($nom_client) && !empty($produit) && $quantite > 0 && $prix_unitaire > 0) {
        // EXIGENCE PAGE 4 : Calcul automatique du montant
        $montant = $quantite * $prix_unitaire;
        
        $stmt = $pdo->prepare("INSERT INTO commande (nom_client, produit, quantite, prix_unitaire, montant) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$nom_client, $produit, $quantite, $prix_unitaire, $montant])) {
            $message = "<div class='alert success'>Succès ! Charge calculée : " . number_format($montant, 0, ',', ' ') . " FCFA</div>";
        } else {
            $message = "<div class='alert error'>Erreur d'insertion SQL.</div>";
        }
    } else {
        $message = "<div class='alert error'>Tous les champs sont obligatoires.</div>";
    }
}

include("header.php");
include("menu.php");
?>

<div class="page-card">
    <h2>Allouer une charge de travail au projet</h2>
    <p class="section-subtitle">Saisie sécurisée des indicateurs de tâches (Norme académique IT2).</p>
    
    <?= $message ?>

    <form action="commande.php" method="POST" class="styled-form">
        <div class="form-group">
            <label for="nom_client">Nom du client / Développeur :</label>
            <input type="text" id="nom_client" name="nom_client" required placeholder="Ex: Amine">
        </div>

        <div class="form-group">
            <label for="produit">Produit / Livrable du code :</label>
            <input type="text" id="produit" name="produit" required placeholder="Ex: Interface CRUD">
        </div>

        <div class="form-group">
            <label for="quantite">Quantité (Volume horaire) :</label>
            <input type="number" id="quantite" name="quantite" min="1" required placeholder="Ex: 2">
        </div>

        <div class="form-group">
            <label for="prix_unitaire">Prix unitaire (Taux horaire en FCFA) :</label>
            <input type="number" id="prix_unitaire" name="prix_unitaire" min="1" required placeholder="Ex: 45000">
        </div>

        <button type="submit" class="btn-submit">Calculer et Enregistrer</button>
    </form>
</div>

<?php 
include("footer.php"); 
?>