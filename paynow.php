<?php
/**
 * Pay Now Page
 * Handles WaafiPay payment processing
 */

$pageTitle = 'Pay Now';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();
$message = '';
$messageType = '';
$bill = null;

// Get bill ID
$bill_id = intval($_GET['bill_id'] ?? 0);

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

// Check if already paid
if ($bill['payment_status'] == 'Success' || $bill['payment_status'] == 'Paid') {
    $message = 'This bill has already been paid!';
    $messageType = 'success';
}

// Process payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $phonenumber = trim($_POST['phone_number'] ?? '');
    $amount = floatval($bill['final_amount']);
    $desc = "Payment for Bill: " . $bill['bill_number'];
    $requestid = rand(100000, 999999);
    $ref = rand(100000, 999999);
    $invoiceid = rand(100000, 999999);
    $timestamp = date("Y-m-d H:i:s");
    
    if (empty($phonenumber)) {
        $message = 'Please enter your phone number!';
        $messageType = 'error';
    } else {
        // Prepare payment data
        $data = array(
            "schemaVersion" => '1.1',
            "requestId" => $requestid,
            "timestamp" => $timestamp,
            "channelName" => 'web',
            "serviceName" => 'API_PURCHASE',
            "serviceParams" => array(
                "merchantUid" => 'M0913716',
                "apiUserId" => '1007632',
                "apiKey" => 'API-69429711AHX',
                "paymentMethod" => "MWALLET_ACCOUNT",
                "payerInfo" => array(
                    "accountNo" => $phonenumber,
                ),
                "transactionInfo" => array(
                    "referenceId" => $ref,
                    "invoiceId" => $invoiceid,
                    "amount" => $amount,
                    "currency" => "USD",
                    "description" => $desc,
                )
            ),
        );
        
        // CURL Request
        $post_data = json_encode($data, JSON_UNESCAPED_SLASHES);
        $url = "https://api.waafipay.net/asm";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $excutecurl = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($curl_error) {
            $message = 'Payment processing error: ' . $curl_error;
            $messageType = 'error';
        } else {
            $returndata = json_decode($excutecurl, true);
            
            if ($returndata) {
                $responseMsg = $returndata['responseMsg'] ?? 'Unknown error';
                $responseCode = $returndata['responseCode'] ?? 0;
                $transactionId = $returndata['transactionId'] ?? null;
                
                // Update payment record
                if ($responseCode == 2001) {
                    $status = 'Success';
                } else {
                    $status = 'Failed';
                }
                
                // Check if payment record exists
                $check_stmt = $conn->prepare("SELECT id FROM payments WHERE bill_id = ?");
                $check_stmt->bind_param("i", $bill_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $check_stmt->close();
                
                if ($check_result->num_rows > 0) {
                    // Update existing payment record
                    $stmt = $conn->prepare("
                        UPDATE payments 
                        SET payment_method = 'WaafiPay',
                            status = ?,
                            transaction_id = ?,
                            reference_id = ?,
                            invoice_id = ?,
                            response_code = ?,
                            response_message = ?,
                            phone_number = ?
                        WHERE bill_id = ?
                    ");
                    $stmt->bind_param("sssssssi", $status, $transactionId, $ref, $invoiceid, $responseCode, $responseMsg, $phonenumber, $bill_id);
                } else {
                    // Insert new payment record
                    $stmt = $conn->prepare("
                        INSERT INTO payments 
                        (bill_id, payment_method, amount, status, transaction_id, reference_id, invoice_id, response_code, response_message, phone_number)
                        VALUES (?, 'WaafiPay', ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("idsssssss", $bill_id, $amount, $status, $transactionId, $ref, $invoiceid, $responseCode, $responseMsg, $phonenumber);
                }
                
                $stmt->execute();
                $stmt->close();
                
                if ($responseCode == 2001) {
                    $message = 'Payment successful! Transaction ID: ' . ($transactionId ?? $ref);
                    $messageType = 'success';
                    // Redirect after 2 seconds
                    header("Refresh: 2; url=invoice.php?id=" . $bill_id);
                } else {
                    $message = 'Payment failed: ' . $responseMsg;
                    $messageType = 'error';
                }
            } else {
                $message = 'Invalid response from payment gateway';
                $messageType = 'error';
            }
        }
    }
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Pay Now - WaafiPay</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($bill): ?>
        <div class="payment-container">
            <div class="payment-bill-info">
                <h2>Bill Information</h2>
                <div class="bill-details-card">
                    <div class="detail-row">
                        <span><strong>Bill Number:</strong></span>
                        <span><?php echo htmlspecialchars($bill['bill_number']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span><strong>Customer:</strong></span>
                        <span><?php echo htmlspecialchars($bill['customer_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span><strong>Amount:</strong></span>
                        <span class="amount-large">₹<?php echo number_format($bill['final_amount'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span><strong>Date:</strong></span>
                        <span><?php echo date('d M Y, h:i A', strtotime($bill['bill_date'])); ?></span>
                    </div>
                    <?php if ($bill['payment_status']): ?>
                        <div class="detail-row">
                            <span><strong>Status:</strong></span>
                            <span class="payment-status <?php echo ($bill['payment_status'] == 'Success' || $bill['payment_status'] == 'Paid') ? 'status-success' : 'status-pending'; ?>">
                                <?php echo htmlspecialchars($bill['payment_status']); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($bill['payment_status'] != 'Success' && $bill['payment_status'] != 'Paid'): ?>
                <div class="payment-form-section">
                    <h2>Payment Form</h2>
                    <div class="payment-form-card">
                        <form method="POST" action="" id="paymentForm">
                            <div class="form-group">
                                <label for="phone_number">Phone Number *</label>
                                <input type="text" 
                                       id="phone_number" 
                                       name="phone_number" 
                                       placeholder="Enter your phone number"
                                       value="<?php echo htmlspecialchars($bill['customer_phone'] ?? ''); ?>"
                                       required
                                       pattern="[0-9+]{10,15}">
                                <small>Enter your mobile money account number</small>
                            </div>
                            
                            <div class="payment-info-box">
                                <h3>Payment Details</h3>
                                <div class="info-row">
                                    <span>Amount to Pay:</span>
                                    <span class="amount">₹<?php echo number_format($bill['final_amount'], 2); ?></span>
                                </div>
                                <div class="info-row">
                                    <span>Payment Method:</span>
                                    <span>WaafiPay (Mobile Wallet)</span>
                                </div>
                                <div class="info-row">
                                    <span>Description:</span>
                                    <span>Payment for Bill <?php echo htmlspecialchars($bill['bill_number']); ?></span>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="process_payment" class="btn btn-primary btn-large">
                                    Pay Now
                                </button>
                                <a href="invoice.php?id=<?php echo $bill_id; ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="payment-success-message">
                    <h3>✓ Payment Completed</h3>
                    <p>This bill has been successfully paid.</p>
                    <a href="invoice.php?id=<?php echo $bill_id; ?>" class="btn btn-primary">View Invoice</a>
                    <a href="reports.php" class="btn btn-secondary">Back to Reports</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.payment-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-top: 24px;
}

.payment-bill-info h2,
.payment-form-section h2 {
    color: #0F172A;
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: 600;
    border-bottom: 2px solid #CBD5E1;
    padding-bottom: 12px;
}

.bill-details-card,
.payment-form-card {
    background: #F8FAFC;
    padding: 24px;
    border-radius: 12px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #CBD5E1;
    font-size: 14px;
}

.detail-row:last-child {
    border-bottom: none;
}

.amount-large {
    font-size: 24px;
    font-weight: 700;
    color: #2563EB;
}

.payment-info-box {
    background: #FFFFFF;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
    border-left: 4px solid #2563EB;
    border: 1px solid #CBD5E1;
}

.payment-info-box h3 {
    margin-bottom: 16px;
    color: #0F172A;
    font-size: 16px;
    font-weight: 600;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    font-size: 14px;
}

.info-row .amount {
    font-weight: 600;
    color: #2563EB;
}

.payment-status {
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-success {
    background: #DCFCE7;
    color: #166534;
}

.status-pending {
    background: #FEF3C7;
    color: #92400E;
}

.status-failed {
    background: #FEE2E2;
    color: #991B1B;
}

.payment-success-message {
    text-align: center;
    padding: 40px;
    background: #DCFCE7;
    border-radius: 12px;
    margin-top: 24px;
    border: 1px solid #86EFAC;
}

.payment-success-message h3 {
    color: #166534;
    font-size: 20px;
    margin-bottom: 16px;
    font-weight: 600;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 24px;
}

@media (max-width: 768px) {
    .payment-container {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
