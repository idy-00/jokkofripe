<?php
// Inclure le header (gère les sessions, BDD, et $is_logged_in)
require_once 'templates/header.php'; 

// --- 0. Vérification de sécurité ---
// Rediriger si l'utilisateur n'est PAS connecté
if (!$is_logged_in) {
    header('Location: connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_username = htmlspecialchars($_SESSION['username'] ?? 'Utilisateur Inconnu');
$is_admin_status = $_SESSION['is_admin'] ? 'Administrateur' : 'Vendeur';


// --- 1. CALCUL DES STATISTIQUES RÉELLES (KPIs) ---
$stats = [
    'articles_postes' => 0,
    'ventes_reussies' => 0,
    'revenu_total' => 0.00,
    'taux_conversion' => 0,
    'total_vues' => 0
];

try {
    // A. Articles Postés (Total) et Vues totales
    $stmt = $pdo->prepare("SELECT COUNT(id), SUM(views) FROM products WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch(PDO::FETCH_NUM);
    $stats['articles_postes'] = $result[0] ?? 0;
    $stats['total_vues'] = $result[1] ?? 0;

    // B. Ventes Réussies et Revenu Total
    $stmt = $pdo->prepare("SELECT COUNT(id), SUM(amount) FROM orders WHERE seller_id = :user_id AND status IN ('paid', 'completed')");
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch(PDO::FETCH_NUM);
    $stats['ventes_reussies'] = $result[0] ?? 0;
    $stats['revenu_total'] = $result[1] ?? 0.00;

    // C. Taux de Conversion
    if ($stats['articles_postes'] > 0) {
        $stats['taux_conversion'] = round(($stats['ventes_reussies'] / $stats['articles_postes']) * 100);
    }

} catch (PDOException $e) {
    error_log("Erreur de récupération des KPIs: " . $e->getMessage());
    // Les stats restent à 0 en cas d'erreur BDD
}


// --- 2. DONNÉES RÉELLES POUR LE GRAPHIQUE D'ÉVOLUTION (6 Derniers Mois) ---

$months = [];
for ($i = 5; $i >= 0; $i--) {
    $months[] = date('M y', strtotime("-$i months")); 
}

$ventes_par_mois = array_fill_keys($months, 0);
$vues_par_mois = array_fill_keys($months, 0);

try {
    // A. Récupération des VENTES par mois
    $stmt_sales = $pdo->prepare("
        SELECT 
            DATE_FORMAT(order_date, '%b %y') as order_month, 
            COUNT(id) as total_sales
        FROM orders
        WHERE seller_id = :user_id 
          AND order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY order_month
    ");
    $stmt_sales->execute(['user_id' => $user_id]);
    $sales_results = $stmt_sales->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($sales_results as $month_label => $count) {
        if (isset($ventes_par_mois[$month_label])) {
            $ventes_par_mois[$month_label] = (int)$count;
        }
    }
    
    // B. Récupération des VUES par mois (approximé par created_at)
    $stmt_views = $pdo->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%b %y') as product_month, 
            SUM(views) as total_views
        FROM products
        WHERE user_id = :user_id 
          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY product_month
    ");
    $stmt_views->execute(['user_id' => $user_id]);
    $views_results = $stmt_views->fetchAll(PDO::FETCH_KEY_PAIR); 

    foreach ($views_results as $month_label => $count) {
        if (isset($vues_par_mois[$month_label])) {
            $vues_par_mois[$month_label] = (int)$count;
        }
    }

} catch (PDOException $e) {
    // Les tableaux restent à 0 en cas d'erreur
}


$performance_data = [
    'labels' => array_keys($ventes_par_mois),
    'ventes_count' => array_values($ventes_par_mois), 
    'vues_count' => array_values($vues_par_mois) 
];

$chart_data_json = json_encode($performance_data);
?>

<div class="mon-compte-dashboard">
    
    <div class="p-4 mb-4 rounded-3 shadow-sm" style="background-color: var(--color-light);">
        <h1 class="display-5 fw-bold" style="color: var(--color-dark);">Bienvenue, <?= $current_username; ?> !</h1>
        <p class="fs-4 text-muted">Espace Vendeur : Votre Tableau de Bord</p>
        <p>Statut : <span class="badge bg-primary"><?= $is_admin_status; ?></span></p>
    </div>

    <h3 class="mb-4" style="color: var(--color-primary);">Vos Indicateurs de Performance Clés</h3>
    <div class="row g-4 mb-5">
        
        <div class="col-lg-3 col-md-6">
            <div class="card kpi-card h-100 shadow-sm p-3 text-center border-start border-3 border-primary">
                <i class="fas fa-box-open fa-2x mb-2 text-primary"></i>
                <h4 class="card-title fw-bold display-6"><?= $stats['articles_postes']; ?></h4>
                <p class="card-text text-muted">Articles Postés</p>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card kpi-card h-100 shadow-sm p-3 text-center border-start border-3 border-success">
                <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                <h4 class="card-title fw-bold display-6"><?= $stats['ventes_reussies']; ?></h4>
                <p class="card-text text-muted">Ventes Réussies</p>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card kpi-card h-100 shadow-sm p-3 text-center border-start border-3 border-secondary">
                <i class="fas fa-wallet fa-2x mb-2" style="color: var(--color-secondary);"></i>
                <h4 class="card-title fw-bold display-6"><?= number_format($stats['revenu_total'], 0, ',', ' '); ?> XOF</h4>
                <p class="card-text text-muted">Revenu Total</p>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card kpi-card h-100 shadow-sm p-3 text-center border-start border-3 border-warning">
                <i class="fas fa-chart-line fa-2x mb-2 text-warning" style="color: var(--color-secondary);"></i>
                <h4 class="card-title fw-bold display-6"><?= $stats['taux_conversion']; ?>%</h4>
                <p class="card-text text-muted">Taux de Conversion (<?= $stats['total_vues']; ?> vues)</p>
            </div>
        </div>
        
    </div> <h3 class="mb-3" style="color: var(--color-primary);">Évolution des Ventes et Vues (6 Derniers Mois)</h3>
    <div class="card shadow-lg p-4" style="height: 400px;">
        <canvas id="sellerPerformanceChart"></canvas>
    </div>
    
    <div class="mt-5 mb-5">
    <h3 class="mb-3" style="color: var(--color-dark);">Actions Rapides</h3>
    <a href="vendre.php" class="btn btn-action me-2 mb-2"><i class="fas fa-plus-circle me-1"></i> Ajouter un article</a>
    <a href="mes-annonces.php" class="btn btn-outline-secondary me-2 mb-2">
        <i class="fas fa-list-check me-1"></i> Gérer mes annonces </a>
    <a href="profil.php" class="btn btn-outline-primary mb-2"><i class="fas fa-cogs me-1"></i> Gérer mon profil</a>
</div>

</div> <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartData = <?= $chart_data_json; ?>;

    const ctx = document.getElementById('sellerPerformanceChart');
    if (!ctx) return;

    const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();
    const secondaryColor = getComputedStyle(document.documentElement).getPropertyValue('--color-secondary').trim();
    
    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.color = 'var(--color-dark)';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Nombre de Ventes',
                    data: chartData.ventes_count,
                    borderColor: primaryColor,
                    backgroundColor: 'rgba(92, 131, 116, 0.4)',
                    pointBackgroundColor: primaryColor,
                    pointBorderColor: '#fff',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: primaryColor,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5
                },
                {
                    label: 'Nombre de Vues (Total)',
                    data: chartData.vues_count,
                    borderColor: secondaryColor,
                    backgroundColor: 'transparent',
                    pointBackgroundColor: secondaryColor,
                    pointBorderColor: '#fff',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: secondaryColor,
                    borderWidth: 2,
                    fill: false,
                    tension: 0.4,
                    pointRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    padding: 10,
                    backgroundColor: 'rgba(52, 58, 64, 0.9)', 
                    titleFont: { weight: 'bold' },
                },
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 20,
                        padding: 15,
                        color: 'var(--color-dark)'
                    }
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        borderDash: [5, 5]
                    },
                    title: {
                        display: true,
                        text: 'Volume'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once 'templates/footer.php';
?>