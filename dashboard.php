<?php
/**
 * Dashboard Page
 * Main landing page after login
 */

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();

// Get statistics
$stats = [];

// Total customers
$result = $conn->query("SELECT COUNT(*) as count FROM customers");
$stats['customers'] = $result->fetch_assoc()['count'];

// Total products
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$stats['products'] = $result->fetch_assoc()['count'];

// Total bills
$result = $conn->query("SELECT COUNT(*) as count FROM bills");
$stats['bills'] = $result->fetch_assoc()['count'];

// Total sales (sum of all bills)
$result = $conn->query("SELECT SUM(final_amount) as total FROM bills");
$row = $result->fetch_assoc();
$stats['sales'] = $row['total'] ?? 0;

// Today's sales
$result = $conn->query("SELECT SUM(final_amount) as total FROM bills WHERE DATE(bill_date) = CURDATE()");
$row = $result->fetch_assoc();
$stats['today_sales'] = $row['total'] ?? 0;

// Recent bills
$recent_bills = [];
$result = $conn->query("
    SELECT b.id, b.bill_number, b.final_amount, b.bill_date, c.name as customer_name 
    FROM bills b 
    JOIN customers c ON b.customer_id = c.id 
    ORDER BY b.bill_date DESC 
    LIMIT 5
");
while ($row = $result->fetch_assoc()) {
    $recent_bills[] = $row;
}

closeDBConnection($conn);
?>
<div class="dashboard">
    <h1>Dashboard</h1>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['customers']; ?></h3>
                <p>Total Customers</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-box"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['products']; ?></h3>
                <p>Total Products</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['bills']; ?></h3>
                <p>Total Bills</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-money-bill"></i>
            </div>
            <div class="stat-info">
                <h3>₹<?php echo number_format($stats['sales'], 2); ?></h3>
                <p>Total Sales</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3>₹<?php echo number_format($stats['today_sales'], 2); ?></h3>
                <p>Today's Sales</p>
            </div>
        </div>
    </div>
    
    <div class="dashboard-section">
        <h2>Recent Bills</h2>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bill Number</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_bills)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No bills found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_bills as $bill): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($bill['bill_number']); ?></td>
                                <td><?php echo htmlspecialchars($bill['customer_name']); ?></td>
                                <td>₹<?php echo number_format($bill['final_amount'], 2); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($bill['bill_date'])); ?></td>
                                <td>
                                    <a href="invoice.php?id=<?php echo $bill['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
