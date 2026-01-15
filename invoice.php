<?php
/**
 * Invoice Page
 * Displays and prints bills/invoices
 */

$pageTitle = 'Invoice';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();

// Get bill ID
$bill_id = intval($_GET['id'] ?? 0);

if ($bill_id <= 0) {
    header('Location: reports.php');
    exit();
}

// Get bill details
$stmt = $conn->prepare("
    SELECT b.*, c.name as customer_name, c.phone as customer_phone, 
           c.email as customer_email, c.address as customer_address,
           p.payment_method, p.status as payment_status
    FROM bills b
    JOIN customers c ON b.customer_id = c.id
    LEFT JOIN payments p ON b.id = p.bill_id
    WHERE b.id = ?
");
$stmt->bind_param("i", $bill_id);
$stmt->execute();
$result = $stmt->get_result();
$bill = $result->fetch_assoc();
$stmt->close();

if (!$bill) {
    header('Location: reports.php');
    exit();
}

// Get bill items
$bill_items = [];
$stmt = $conn->prepare("
    SELECT bi.*, p.name as product_name
    FROM bill_items bi
    JOIN products p ON bi.product_id = p.id
    WHERE bi.bill_id = ?
");
$stmt->bind_param("i", $bill_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $bill_items[] = $row;
}
$stmt->close();

?>
<div class="invoice-container">
    <div class="invoice-actions">
        <button onclick="window.print()" class="btn btn-primary">Print Invoice</button>
        <?php 
        // Check payment status
        $payment_status = $bill['payment_method'] ?? '';
        $stmt = $conn->prepare("SELECT status FROM payments WHERE bill_id = ?");
        $stmt->bind_param("i", $bill_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $payment = $result->fetch_assoc();
        $stmt->close();
        $is_paid = ($payment && ($payment['status'] == 'Success' || $payment['status'] == 'Paid'));
        ?>
        <?php if (!$is_paid): ?>
            <a href="paynow.php?bill_id=<?php echo $bill_id; ?>" class="btn btn-success">Pay Now (WaafiPay)</a>
        <?php else: ?>
            <span class="btn btn-success" style="opacity: 0.7; cursor: not-allowed;">Paid</span>
        <?php endif; ?>
        <a href="reports.php" class="btn btn-secondary">Back to Reports</a>
    </div>
    
    <div class="invoice" id="invoice">
        <div class="invoice-header">
            <div class="invoice-logo">
                <h1>Electronic Billing System</h1>
            </div>
            <div class="invoice-info">
                <h2>INVOICE</h2>
                <p><strong>Bill Number:</strong> <?php echo htmlspecialchars($bill['bill_number']); ?></p>
                <p><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($bill['bill_date'])); ?></p>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="invoice-section">
                <div class="invoice-customer">
                    <h3>Bill To:</h3>
                    <p><strong><?php echo htmlspecialchars($bill['customer_name']); ?></strong></p>
                    <?php if ($bill['customer_phone']): ?>
                        <p>Phone: <?php echo htmlspecialchars($bill['customer_phone']); ?></p>
                    <?php endif; ?>
                    <?php if ($bill['customer_email']): ?>
                        <p>Email: <?php echo htmlspecialchars($bill['customer_email']); ?></p>
                    <?php endif; ?>
                    <?php if ($bill['customer_address']): ?>
                        <p>Address: <?php echo htmlspecialchars($bill['customer_address']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="invoice-items">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bill_items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                <td>₹<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="invoice-summary">
                <div class="summary-details">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₹<?php echo number_format($bill['total_amount'], 2); ?></span>
                    </div>
                    <?php if ($bill['tax_amount'] > 0): ?>
                        <div class="summary-row">
                            <span>Tax:</span>
                            <span>₹<?php echo number_format($bill['tax_amount'], 2); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($bill['discount'] > 0): ?>
                        <div class="summary-row">
                            <span>Discount:</span>
                            <span>-₹<?php echo number_format($bill['discount'], 2); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row total">
                        <span><strong>Total Amount:</strong></span>
                        <span><strong>₹<?php echo number_format($bill['final_amount'], 2); ?></strong></span>
                    </div>
                    <div class="summary-row">
                        <span><strong>Payment Method:</strong></span>
                        <span><strong><?php echo htmlspecialchars($bill['payment_method'] ?? 'Not Paid'); ?></strong></span>
                    </div>
                    <?php if (isset($bill['payment_status']) && $bill['payment_status']): ?>
                        <div class="summary-row">
                            <span><strong>Payment Status:</strong></span>
                            <span class="payment-status <?php echo ($bill['payment_status'] == 'Success' || $bill['payment_status'] == 'Paid') ? 'status-success' : (($bill['payment_status'] == 'Failed') ? 'status-failed' : 'status-pending'); ?>">
                                <strong><?php echo htmlspecialchars($bill['payment_status']); ?></strong>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="invoice-footer">
                <p>Thank you for your business!</p>
                <p>This is a computer-generated invoice.</p>
            </div>
        </div>
    </div>
</div>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; ?>
