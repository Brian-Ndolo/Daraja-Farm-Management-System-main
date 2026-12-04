<?php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1 || !isset($_SESSION['username'])) {
    header("Location: login1.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "fms");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$username = $_SESSION['username'];

$sessionCart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

function calculateCartTotal($cart) {
    $total = 0;
    if(!empty($cart)) {
        foreach($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
    }
    return $total;
}

function getCartCount($sessionCart) {
    return !empty($sessionCart) ? count($sessionCart) : 0;
}

$totalRevenue = 0;
$result = $conn->query("SELECT SUM(amount) as total FROM orders WHERE order_status = 'Completed'");
if($result && $row = $result->fetch_assoc()) {
    $totalRevenue = $row['total'] ?? 0;
}

$currentMonthSales = 0;
$currentMonthStart = date('Y-m-01');
$result = $conn->query("SELECT SUM(amount) as total FROM orders WHERE order_date >= '$currentMonthStart' AND order_status = 'Completed'");
if($result && $row = $result->fetch_assoc()) {
    $currentMonthSales = $row['total'] ?? 0;
}

$pendingOrders = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'Pending'");
if($result) {
    $pendingOrders = $result->fetch_assoc()['count'];
}

function getOrderStatusBadgeClass($status) {
    switch($status) {
        case 'Completed': return 'success';
        case 'Pending': return 'warning';
        case 'Cancelled': return 'danger';
        default: return 'secondary';
    }
}

$lowStockProducts = [];
$result = $conn->query("SELECT id, name, stock_quantity FROM products WHERE stock_quantity <= 10 ORDER BY stock_quantity ASC LIMIT 5");
if($result) {
    while($row = $result->fetch_assoc()) {
        $lowStockProducts[] = $row;
    }
}

$categoryStats = [];
$result = $conn->query("SELECT category, SUM(stock_quantity) as total_stock FROM products GROUP BY category ORDER BY total_stock DESC");
if($result) {
    while($row = $result->fetch_assoc()) {
        $categoryStats[] = $row;
    }
}

$topProducts = [];
$thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));
$stmt = $conn->prepare("
    SELECT p.id, p.name, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE o.order_date >= ? AND o.order_status = 'Completed'
    GROUP BY p.id, p.name
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->bind_param("s", $thirtyDaysAgo);
$stmt->execute();
$result = $stmt->get_result();
if($result) {
    while($row = $result->fetch_assoc()) {
        $topProducts[] = $row;
    }
}
$stmt->close();

$monthlySalesData = [];
$result = $conn->query("
    SELECT DATE_FORMAT(order_date, '%Y-%m') as month, SUM(amount) as revenue
    FROM orders
    WHERE order_status = 'Completed'
    GROUP BY month
    ORDER BY month DESC
    LIMIT 12
");
if($result) {
    while($row = $result->fetch_assoc()) {
        $monthlySalesData[] = $row;
    }
}
$monthlySalesData = array_reverse($monthlySalesData);

$orderStatusData = [];
$result = $conn->query("SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status");
if($result) {
    while($row = $result->fetch_assoc()) {
        $orderStatusData[$row['order_status']] = $row['count'];
    }
}

$recentOrders = [];
$result = $conn->query("SELECT id, customer_name, amount, order_status, order_date FROM orders ORDER BY order_date DESC LIMIT 5");
if($result) {
    while($row = $result->fetch_assoc()) {
        $recentOrders[] = $row;
    }
}

function getInsight($type, $value) {
    switch($type) {
        case 'low_stock':
            return "Stock Alert: <strong>{$value['name']}</strong> has only <strong>{$value['stock_quantity']}</strong> units left. Consider restocking soon.";
        case 'revenue_growth':
            if($value > 0) {
                return "Growth Alert: Revenue increased by <strong>{$value}%</strong> compared to last month. Good performance!";
            } else {
                return "Trend Alert: Revenue decreased by <strong>" . abs($value) . "%</strong> compared to last month. Review marketing strategy.";
            }
        case 'high_demand_30d':
            return "Demand Alert (30d): <strong>{$value}</strong> products have high demand in the last 30 days. Monitor inventory levels.";
        case 'cart_items':
            if(!empty($value)) {
                return "Cart Alert: <strong>" . count($value) . "</strong> items currently in your cart. Complete your checkout.";
            }
        default:
            return "";
    }
}

$cartTotal = calculateCartTotal($sessionCart);
$cartItemCount = getCartCount($sessionCart);
$revenueGrowth = 0;

$prevMonthStart = date('Y-m-01', strtotime('-1 month'));
$prevMonthEnd = date('Y-m-t', strtotime('-1 month'));
$prevMonthSales = 0;
$result = $conn->query("SELECT SUM(amount) as total FROM orders WHERE order_date BETWEEN '$prevMonthStart' AND '$prevMonthEnd' AND order_status = 'Completed'");
if($result && $row = $result->fetch_assoc()) {
    $prevMonthSales = $row['total'] ?? 0;
}
if($prevMonthSales > 0) {
    $revenueGrowth = round((($currentMonthSales - $prevMonthSales) / $prevMonthSales) * 100, 2);
} elseif($currentMonthSales > 0) {
    $revenueGrowth = 100;
}

$highDemandThreshold = 20;
$highDemandProducts = [];
if(!empty($topProducts)) {
    foreach($topProducts as $product) {
        if($product['total_sold'] >= $highDemandThreshold) {
            $highDemandProducts[] = $product['name'];
        }
    }
}

$monthlyChartLabels = [];
$monthlyChartValues = [];
foreach($monthlySalesData as $data) {
    $monthlyChartLabels[] = date('M Y', strtotime($data['month'] . '-01'));
    $monthlyChartValues[] = $data['revenue'];
}

$categoryChartLabels = [];
$categoryChartValues = [];
foreach($categoryStats as $data) {
    $categoryChartLabels[] = htmlspecialchars($data['category'], ENT_QUOTES, 'UTF-8');
    $categoryChartValues[] = $data['total_stock'];
}

$statusLabels = array_keys($orderStatusData);
$statusValues = array_values($orderStatusData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Farm Intelligence Dashboard - Daraja Farm Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            min-height: 100vh;
        }
        .header {
            background: #2c8c3c;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .kpi-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }
        .kpi-icon {
            font-size: 2.5rem;
        }
        .chart-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .alert-card {
            border-left: 4px solid #ffc107;
        }
        .table-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .nav-link {
            color: white !important;
        }
        .nav-link:hover {
            color: #ffeb3b !important;
        }
        .sidebar {
            background: #2c8c3c;
            min-height: 100vh;
            padding: 20px;
        }
        .sidebar .nav-link {
            color: white;
            margin: 10px 0;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.1);
        }
        .alert-item {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            background: #fff3cd;
            border: 1px solid #ffc107;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 sidebar">
                <h4 class="text-white mb-4">Dashboard</h4>
                <a href="admin-panel1.php" class="nav-link">Admin Panel</a>
                <a href="intelligence-dashboard.php" class="nav-link active">Intelligence Dashboard</a>
                <a href="fruit-vegetable-sales.php" class="nav-link">Shop</a>
                <a href="orders.php" class="nav-link">Orders</a>
                <a href="logout1.php" class="nav-link">Logout</a>
            </nav>

            <main class="col-md-9 col-lg-10 p-4">
                <div class="header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">Smart Farm Intelligence Dashboard</h2>
                        <p class="mb-0 opacity-75">Welcome, <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card kpi-card text-center bg-success text-white">
                            <div class="card-body">
                                <div class="kpi-icon mb-2">💰</div>
                                <h5 class="card-title">Lifetime Revenue</h5>
                                <p class="card-text display-block font-weight-bold">KSh <?php echo number_format($totalRevenue, 2); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card kpi-card text-center bg-primary text-white">
                            <div class="card-body">
                                <div class="kpi-icon mb-2">📈</div>
                                <h5 class="card-title">Current Month Sales</h5>
                                <p class="card-text display-block font-weight-bold">KSh <?php echo number_format($currentMonthSales, 2); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card kpi-card text-center bg-warning text-white">
                            <div class="card-body">
                                <div class="kpi-icon mb-2">🕒</div>
                                <h5 class="card-title">Pending Orders</h5>
                                <p class="card-text display-block font-weight-bold"><?php echo $pendingOrders; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card kpi-card text-center bg-info text-white">
                            <div class="card-body">
                                <div class="kpi-icon mb-2">🛒</div>
                                <h5 class="card-title">Cart Items</h5>
                                <p class="card-text display-block font-weight-bold"><?php echo $cartItemCount; ?> items / KSh <?php echo number_format($cartTotal, 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-8 mb-4">
                        <div class="card chart-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Monthly Sales Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="salesChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-4">
                        <div class="card chart-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Inventory by Category</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="inventoryChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-4 mb-4">
                        <div class="card chart-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Order Status</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="statusChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-8 mb-4">
                        <div class="card chart-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Top Selling Products</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Units Sold</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($topProducts as $product): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo $product['total_sold']; ?></td>
                                            <td>KSh <?php echo number_format($product['revenue'], 2); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-6 mb-4">
                        <div class="card table-card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">🚨 Alerts & Insights</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $insights = [];
                                foreach($lowStockProducts as $product) {
                                    $insights[] = getInsight('low_stock', $product);
                                }
                                if(!empty($highDemandProducts)) {
                                    $insights[] = getInsight('high_demand_30d', implode(', ', $highDemandProducts));
                                }
                                if(getInsight('cart_items', $sessionCart) !== '') {
                                    $insights[] = getInsight('cart_items', $sessionCart);
                                }
                                $revenueInsight = getInsight('revenue_growth', $revenueGrowth);
                                if($revenueInsight !== '') {
                                    $insights[] = $revenueInsight;
                                }

                                if(!empty($insights)) {
                                    foreach($insights as $insight) {
                                        echo "<div class='alert-item'>" . $insight . "</div>";
                                    }
                                } else {
                                    echo "<div class='alert-item text-success'>No active alerts. All systems operating normally.</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="card table-card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">📋 Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if(!empty($recentOrders)): ?>
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($recentOrders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>KSh <?php echo number_format($order['amount'], 2); ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = 'secondary';
                                                if($order['order_status'] == 'Completed') $badgeClass = 'success';
                                                elseif($order['order_status'] == 'Pending') $badgeClass = 'warning';
                                                elseif($order['order_status'] == 'Cancelled') $badgeClass = 'danger';
                                                echo "<span class='badge badge-" . htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($order['order_status'], ENT_QUOTES, 'UTF-8') . '</span>';
                                                ?>
                                            </td>
                                            <td><?php echo date('Y-m-d', strtotime($order['order_date'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php else: ?>
                                <p class="text-muted">No recent orders found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-6 mb-4">
                        <div class="card table-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">⚠️ Low Stock Products</h5>
                            </div>
                            <div class="card-body">
                                <?php if(!empty($lowStockProducts)): ?>
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Stock Quantity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($lowStockProducts as $product): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><span class="badge badge-danger"><?php echo $product['stock_quantity']; ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php else: ?>
                                <p class="text-success">All products have adequate stock levels.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="card table-card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0">📊 Revenue Growth Analysis</h5>
                            </div>
                            <div class="card-body text-center">
                                <h1 class="display-1"><?php echo $revenueGrowth >= 0 ? '+' : ''; echo $revenueGrowth; ?>%</h1>
                                <p class="text-muted">Compared to previous month</p>
                                <?php if($revenueGrowth >= 0): ?>
                                <p class="text-success font-weight-bold">Revenue is growing!</p>
                                <?php else: ?>
                                <p class="text-warning font-weight-bold">Review sales and marketing strategies.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        var monthlyLabels = <?php echo json_encode($monthlyChartLabels); ?>;
        var monthlyData = <?php echo json_encode($monthlyChartValues); ?>;

        var salesCtx = document.getElementById('salesChart').getContext('2d');
        var salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Monthly Revenue',
                    data: monthlyData,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        var categoryLabels = <?php echo json_encode($categoryChartLabels); ?>;
        var categoryData = <?php echo json_encode($categoryChartValues); ?>;

        var inventoryCtx = document.getElementById('inventoryChart').getContext('2d');
        var inventoryChart = new Chart(inventoryCtx, {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [{
                    label: 'Stock by Category',
                    data: categoryData,
                    backgroundColor: '#17a2b8',
                    borderColor: '#138496',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        var statusLabels = <?php echo json_encode($statusLabels); ?>;
        var statusData = <?php echo json_encode($statusValues); ?>;

        var statusCtx = document.getElementById('statusChart').getContext('2d');
        var statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#6c757d'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true
            }
        });
    </script>
</body>
</html>