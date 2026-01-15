<?php
/**
 * Reports Page
 * Displays bills, sales reports, and customer-wise billing history
 */

$pageTitle = 'Reports';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();

// Get filter parameters
$filter_type = $_GET['filter'] ?? 'all';
$filter_date = $_GET['date'] ?? date('Y-m-d');
$customer_id = intval($_GET['customer_id'] ?? 0);

// Build query based on filters
$where_conditions = [];
$params = [];
$types = '';

if ($filter_type == 'today') {
    $where_conditions[] = "DATE(b.bill_date) = CURDATE()";
} elseif ($filter_type == 'date') {
    $where_conditions[] = "DATE(b.bill_date) = ?";
    $params[] = $filter_date;
    $types .= 's';
} elseif ($filter_type == 'customer' && $customer_id > 0) {
    $where_conditions[] = "b.customer_id = ?";
    $params[] = $customer_id;
    $types .= 'i';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get all bills
$query = "
    SELECT b.*, c.name as customer_name, c.phone as customer_phone, p.payment_method, p.status as payment_status
    FROM bills b
    JOIN customers c ON b.customer_id = c.id
    LEFT JOIN payments p ON b.id = p.bill_id
    $where_clause
    ORDER BY b.bill_date DESC
";

$bills = [];
if (empty($params)) {
    $result = $conn->query($query);
} else {
    $stmt = $conn->prepare($query);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}

while ($row = $result->fetch_assoc()) {
    $bills[] = $row;
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_bills,
    SUM(final_amount) as total_sales,
    AVG(final_amount) as avg_bill_amount
    FROM bills $where_clause";

$stats = [];
if (empty($params)) {
    $result = $conn->query($stats_query);
} else {
    $stmt = $conn->prepare($stats_query);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}
$stats = $result->fetch_assoc();

// Get all customers for filter
$customers = [];
$result = $conn->query("SELECT * FROM customers ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Reports & Bills</h1>
    
    <div class="reports-filters">
        <form method="GET" action="" class="filter-form" id="filterForm">
            <div class="form-group">
                <label for="filter">Filter:</label>
                <select id="filter" name="filter" onchange="handleFilterChange()">
                    <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>All Bills</option>
                    <option value="today" <?php echo $filter_type == 'today' ? 'selected' : ''; ?>>Today's Bills</option>
                    <option value="date" <?php echo $filter_type == 'date' ? 'selected' : ''; ?>>Select Date</option>
                    <option value="customer" <?php echo $filter_type == 'customer' ? 'selected' : ''; ?>>By Customer</option>
                </select>
            </div>
            
            <?php if ($filter_type == 'date'): ?>
                <div class="form-group">
                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" required>
                </div>
            <?php endif; ?>
            
            <?php if ($filter_type == 'customer'): ?>
                <div class="form-group">
                    <label for="customer_id">Customer:</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>" 
                                    <?php echo $customer_id == $customer['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($customer['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <button type="submit" class="btn btn-primary">Apply Filter</button>
            <a href="reports.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
    
    <script>
    function handleFilterChange() {
        const filter = document.getElementById('filter').value;
        if (filter === 'all' || filter === 'today') {
            document.getElementById('filterForm').submit();
        }
    }
    </script>
    
    <div class="reports-stats">
        <div class="stat-card">
            <h3>Total Bills</h3>
            <p><?php echo $stats['total_bills'] ?? 0; ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Sales</h3>
            <p>₹<?php echo number_format($stats['total_sales'] ?? 0, 2); ?></p>
        </div>
        <div class="stat-card">
            <h3>Average Bill Amount</h3>
            <p>₹<?php echo number_format($stats['avg_bill_amount'] ?? 0, 2); ?></p>
        </div>
    </div>
    
    <div class="table-section">
        <h2>Bills List</h2>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bill Number</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bills)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No bills found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bills as $bill): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($bill['bill_number']); ?></td>
                                <td><?php echo htmlspecialchars($bill['customer_name']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($bill['bill_date'])); ?></td>
                                <td>₹<?php echo number_format($bill['final_amount'], 2); ?></td>
                                <td>
                                    <?php 
                                    $status = $bill['payment_status'] ?? 'Pending';
                                    $statusClass = ($status == 'Success' || $status == 'Paid') ? 'status-success' : (($status == 'Failed') ? 'status-failed' : 'status-pending');
                                    ?>
                                    <span class="payment-status <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                    <?php if ($bill['payment_method']): ?>
                                        <br><small>(<?php echo htmlspecialchars($bill['payment_method']); ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="invoice.php?id=<?php echo $bill['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    <?php if ($status != 'Success' && $status != 'Paid'): ?>
                                        <a href="paynow.php?bill_id=<?php echo $bill['id']; ?>" class="btn btn-sm btn-success">Pay Now</a>
                                    <?php endif; ?>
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
