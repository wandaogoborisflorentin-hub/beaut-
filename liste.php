<?php
require_once("connexion.php"); 

$message = "";
$mode_edition = false;
$commande_a_modifier = null;

// ================= TRAITEMENT : ACTION SUPPRIMER =================
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("DELETE FROM commande WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: liste.php");
    exit;
}

// ================= TRAITEMENT : ENCLENCHER LE MODE ÉDITION =================
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM commande WHERE id = ?");
    $stmt->execute([$id]);
    $commande_a_modifier = $stmt->fetch();
    if ($commande_a_modifier) {
        $mode_edition = true;
    }
}

// ================= TRAITEMENT : ENREGISTRER LA MODIFICATION (POST) =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_modification'])) {
    $id = intval($_POST['id']);
    $nom_client = htmlspecialchars(trim($_POST['nom_client']));
    $produit = htmlspecialchars(trim($_POST['produit']));
    $quantite = intval($_POST['quantite']);
    $prix_unitaire = floatval($_POST['prix_unitaire']);
    
    if (!empty($nom_client) && !empty($produit) && $quantite > 0 && $prix_unitaire > 0) {
        $montant = $quantite * $prix_unitaire;
        
        $stmt = $pdo->prepare("UPDATE commande SET nom_client = ?, produit = ?, quantite = ?, prix_unitaire = ?, montant = ? WHERE id = ?");
        if ($stmt->execute([$nom_client, $produit, $quantite, $prix_unitaire, $montant, $id])) {
            $message = "<div class='alert success'>La ligne ID $id a été modifiée avec succès !</div>";
        } else {
            $message = "<div class='alert error'>Erreur lors de la mise à jour.</div>";
        }
    }
}

// Extraction globale mise à jour
$stmt = $pdo->query("SELECT * FROM commande ORDER BY id DESC");
$commandes = $stmt->fetchAll();

// Calcul de la somme totale cumulée en BDD
$total_stmt = $pdo->query("SELECT SUM(montant) AS total FROM commande");
$total_row = $total_stmt->fetch();
$total_general = $total_row['total'] ? $total_row['total'] : 0;

include("header.php"); 
include("menu.php");   
?>

<div class="page-card">
    <h2>Tableau de suivi des livrables et charges associées</h2>
    <p class="section-subtitle">Visualisation dynamique des flux de la table <code>commande</code>.</p>

    <?= $message ?>

    <table class="data-table" border="1">
        <thead>
            <tr>
                <th>ID</th>
                <th>Client</th>
                <th>Produit</th>
                <th>Quantité</th>
                <th>Prix</th>
                <th>Montant</th>
                <th>ACTION</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($commandes) > 0): ?>
                <?php foreach ($commandes as $cmd): ?>
                    <?php 
                    // Correction de la syntaxe de sélection de ligne
                    $classe_ligne = "";
                    if ($mode_edition && $commande_a_modifier['id'] == $cmd['id']) {
                        $classe_ligne = "row-editing";
                    }
                    ?>
                    <tr class="<?php echo $classe_ligne; ?>">
                        <td><?php echo $cmd['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($cmd['nom_client']); ?></strong></td>
                        <td><?php echo htmlspecialchars($cmd['produit']); ?></td>
                        <td><?php echo $cmd['quantite']; ?></td>
                        <td><?php echo number_format($cmd['prix_unitaire'], 0, ',', ' '); ?></td>
                        <td><strong><?php echo number_format($cmd['montant'], 0, ',', ' '); ?></strong></td>
                        <td class="actions-cell">
                            <a href="liste.php?action=edit&id=<?php echo $cmd['id']; ?>" class="btn-action edit-btn">Modifier</a>
                            <a href="liste.php?action=delete&id=<?php echo $cmd['id']; ?>" class="btn-action delete-btn" onclick="return confirm('Supprimer cet enregistrement ?')">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">Aucune donnée enregistrée.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="total-box">
        <h3>Indicateur Budgétaire Global</h3>
        <p class="total-text">
            <?php 
                echo "Le montant total des ventes est: ".$total_general." FCFA"; 
            ?>
        </p>
    </div>
</div>

<?php if ($mode_edition): ?>
<div class="page-card edit-form-container">
    <h3 style="color: #d97706; margin-bottom: 15px;">⚠️ Modification de la ligne ID: <?php echo $commande_a_modifier['id']; ?></h3>
    <form action="liste.php" method="POST" class="styled-form">
        <input type="hidden" name="id" value="<?php echo $commande_a_modifier['id']; ?>">
        
        <div class="form-group">
            <label>Nom du client :</label>
            <input type="text" name="nom_client" value="<?php echo htmlspecialchars($commande_a_modifier['nom_client']); ?>" required>
        </div>

        <div class="form-group">
            <label>Produit :</label>
            <input type="text" name="produit" value="<?php echo htmlspecialchars($commande_a_modifier['produit']); ?>" required>
        </div>

        <div class="form-group">
            <label>Quantité :</label>
            <input type="number" name="quantite" value="<?php echo $commande_a_modifier['quantite']; ?>" min="1" required>
        </div>

        <div class="form-group">
            <label>Prix unitaire (FCFA) :</label>
            <input type="number" name="prix_unitaire" value="<?php echo $commande_a_modifier['prix_unitaire']; ?>" min="1" required>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 10px;">
            <button type="submit" name="enregistrer_modification" class="btn-submit" style="background-color: #d97706;">Enregistrer les changements</button>
            <a href="liste.php" class="btn-action" style="background-color: #e2e8f0; color: #475569; display: flex; align-items: center; justify-content: center; text-decoration: none; padding: 0 15px; border-radius: 6px; font-weight: bold;">Annuler</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php 
include("footer.php"); 
?>