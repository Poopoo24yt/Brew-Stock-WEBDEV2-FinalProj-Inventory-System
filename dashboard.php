<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "inventorysystemdb");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$totalProducts = $conn->query("SELECT COUNT(*) as t FROM products")->fetch_assoc()['t'];
$totalStocks   = $conn->query("SELECT COALESCE(SUM(quantity),0) as t FROM products")->fetch_assoc()['t'];

$lowStockResult = $conn->query("SELECT id, product_name, quantity FROM products WHERE quantity < 10 ORDER BY quantity ASC");
$lowStockItems  = [];
while ($row = $lowStockResult->fetch_assoc()) $lowStockItems[] = $row;
$lowStockCount  = count($lowStockItems);

$recentResult   = $conn->query("SELECT id, product_name, category, quantity, price FROM products ORDER BY date DESC LIMIT 5");
$recentProducts = [];
while ($row = $recentResult->fetch_assoc()) $recentProducts[] = $row;

// Chart data: stock quantity by category
$categoryResult = $conn->query("SELECT category, SUM(quantity) as total FROM products GROUP BY category ORDER BY total DESC");
$chartCatLabels = [];
$chartCatData   = [];
while ($row = $categoryResult->fetch_assoc()) {
    $chartCatLabels[] = $row['category'];
    $chartCatData[]   = (int)$row['total'];
}

$conn->close();

$initials = strtoupper(substr($_SESSION['fullname'], 0, 1));

$catLabelsJson = json_encode($chartCatLabels);
$catDataJson   = json_encode($chartCatData);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brew & Stock  Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash-body">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="bean-icon">B&amp;S</span>
            <h2>Brew & Stock</h2>
            <p>Inventory System</p>
        </div>

        <div class="nav-label">Navigation</div>
        <a href="dashboard.php" class="nav-item active">
            Dashboard
        </a>
        <a href="inventory.php" class="nav-item">
            Inventory
        </a>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="user-avatar"><?php echo $initials; ?></div>
                <div class="user-info">
                    <p><?php echo htmlspecialchars($_SESSION['fullname']); ?></p>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            <form class="logout-form" action="dashboard.php" method="POST">
                <button type="submit" name="logout" value="true" onclick="return confirm('Are you sure you want to sign out?');">Sign Out</button>
            </form>
        </div>
    </aside>

    <main class="main-content">

        <div class="page-header">
            <h1>Dashboard</h1>
            <p>Good day, <?php echo htmlspecialchars($_SESSION['fullname']); ?>. Here's your inventory overview.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total Products</div>
                <div class="value"><?php echo $totalProducts; ?></div>
                <div class="sub">SKUs in system</div>
            </div>
            <div class="stat-card">
                <div class="label">Total Stock Units</div>
                <div class="value"><?php echo number_format($totalStocks); ?></div>
                <div class="sub">Units on hand</div>
            </div>
            <div class="stat-card warning">
                <div class="label">Low Stock Alerts</div>
                <div class="value"><?php echo $lowStockCount; ?></div>
                <div class="sub">Items below 10 units</div>
            </div>
        </div>

        <div class="dash-grid">

            <div class="panel">
                <div class="panel-title">Recently Added Products</div>
                <?php if (count($recentProducts) > 0): ?>
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentProducts as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['category']); ?></td>
                            <td>
                                <?php
                                    $qty = $p['quantity'];
                                    $cls = $qty < 10 ? 'badge-low' : ($qty < 30 ? 'badge-warn' : 'badge-ok');
                                ?>
                                <span class="badge <?php echo $cls; ?>"><?php echo $qty; ?></span>
                            </td>
                            <td><?php echo number_format($p['price'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:var(--latte);font-size:13px;">No products added yet.</p>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="panel-title">Low Stock Items</div>
                <?php if (count($lowStockItems) > 0): ?>
                <ul class="low-stock-list">
                    <?php foreach ($lowStockItems as $item): ?>
                    <li>
                        <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                        <span class="qty"><?php echo $item['quantity']; ?> left</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p style="color:var(--latte);font-size:13px;">All items are well stocked. </p>
                <?php endif; ?>
            </div>

        </div>

        <!-- CHARTS ROW -->
        <div class="charts-grid">

            <div class="panel">
                <div class="panel-title">Inventory Overview</div>
                <div class="chart-wrap">
                    <canvas id="overviewChart"></canvas>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">Stock by Category</div>
                <div class="chart-wrap chart-wrap--doughnut">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>

        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    Chart.defaults.color = '#c8895a';
    Chart.defaults.font.family = "'Lato', sans-serif";

    // Bar chart: Inventory Overview
    const overviewCtx = document.getElementById('overviewChart').getContext('2d');
    new Chart(overviewCtx, {
        type: 'bar',
        data: {
            labels: ['Total Products', 'Total Stock Units', 'Low Stock Items'],
            datasets: [{
                label: 'Count',
                data: [<?php echo $totalProducts; ?>, <?php echo $totalStocks; ?>, <?php echo $lowStockCount; ?>],
                backgroundColor: [
                    'rgba(201,147,58,0.55)',
                    'rgba(139,69,19,0.75)',
                    'rgba(180,40,40,0.55)'
                ],
                borderColor: [
                    'rgba(201,147,58,1)',
                    'rgba(200,137,90,1)',
                    'rgba(220,80,80,1)'
                ],
                borderWidth: 1.5,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(46,26,14,0.95)',
                    borderColor: 'rgba(201,147,58,0.3)',
                    borderWidth: 1,
                    titleColor: '#f5e6d3',
                    bodyColor: '#c8895a',
                    padding: 10
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(201,147,58,0.07)' },
                    ticks: { color: '#c8895a', font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(201,147,58,0.07)' },
                    ticks: { color: '#c8895a', font: { size: 11 }, stepSize: 1 }
                }
            }
        }
    });

    // Doughnut chart: Stock by Category
    const catLabels = <?php echo $catLabelsJson; ?>;
    const catData   = <?php echo $catDataJson; ?>;

    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{
                data: catData,
                backgroundColor: [
                    'rgba(201,147,58,0.75)',
                    'rgba(139,69,19,0.75)',
                    'rgba(200,137,90,0.75)',
                    'rgba(74,37,18,0.85)',
                    'rgba(180,40,40,0.65)',
                    'rgba(245,230,211,0.35)'
                ],
                borderColor: 'rgba(46,26,14,0.8)',
                borderWidth: 2,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#c8895a',
                        font: { size: 11 },
                        padding: 14,
                        boxWidth: 12,
                        boxHeight: 12
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(46,26,14,0.95)',
                    borderColor: 'rgba(201,147,58,0.3)',
                    borderWidth: 1,
                    titleColor: '#f5e6d3',
                    bodyColor: '#c8895a',
                    padding: 10,
                    callbacks: {
                        label: function(ctx) {
                            return ' ' + ctx.label + ': ' + ctx.parsed + ' units';
                        }
                    }
                }
            }
        }
    });
    </script>

</body>
</html>
