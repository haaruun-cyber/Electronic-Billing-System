<?php
/**
 * Create Bill Page
 * Handles bill creation with multiple products
 */

$pageTitle = 'Create Bill';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();
$message = '';
$messageType = '';

// Get all customers
$customers = [];
$result = $conn->query("SELECT * FROM customers ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

// Get all products
$products = [];
$result = $conn->query("SELECT * FROM products WHERE quantity > 0 ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Handle bill creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_bill'])) {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $tax_rate = floatval($_POST['tax_rate'] ?? 0);
    $discount = floatval($_POST['discount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $items = json_decode($_POST['items'] ?? '[]', true);
    
    if ($customer_id > 0 && !empty($items)) {
        // Generate bill number
        $bill_number = 'BILL-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Calculate totals
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += floatval($item['subtotal']);
        }
        
        $tax_amount = ($subtotal * $tax_rate) / 100;
        $final_amount = $subtotal + $tax_amount - $discount;
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert bill
            $stmt = $conn->prepare("INSERT INTO bills (bill_number, customer_id, total_amount, tax_amount, discount, final_amount) VALUES (?, ?, ?, ?, ?, ?)");
            // $stmt->bind_param("siddd", $bill_number, $customer_id, $subtotal, $tax_amount, $discount, $final_amount);
            $stmt->bind_param(
                "sidddd",
                $bill_number,
                $customer_id,
                $subtotal,
                $tax_amount,
                $discount,
                $final_amount
            );
            $stmt->execute();
            $bill_id = $conn->insert_id;
            $stmt->close();
            
            // Insert bill items and update product quantities
            foreach ($items as $item) {
                $product_id = intval($item['product_id']);
                $quantity = intval($item['quantity']);
                $price = floatval($item['price']);
                $subtotal_item = floatval($item['subtotal']);
                
                // Insert bill item
                $stmt = $conn->prepare("INSERT INTO bill_items (bill_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $bill_id, $product_id, $quantity, $price, $subtotal_item);
                $stmt->execute();
                $stmt->close();
                
                // Update product quantity
                $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                $stmt->bind_param("ii", $quantity, $product_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Insert payment
            $stmt = $conn->prepare("INSERT INTO payments (bill_id, payment_method, amount) VALUES (?, ?, ?)");
            $stmt->bind_param("isd", $bill_id, $payment_method, $final_amount);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to invoice page
            header('Location: invoice.php?id=' . $bill_id);
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $message = 'Error creating bill: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Please select a customer and add at least one product!';
        $messageType = 'error';
    }
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Create New Bill</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="" id="billForm">
        <div class="bill-form-grid">
            <div class="bill-customer-section">
                <h2>Customer Information</h2>
                <div class="form-group">
                    <label for="customer_id">Select Customer *</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['name'] . ' - ' . $customer['phone']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="bill-products-section">
                <h2>Add Products</h2>
                <div class="form-group">
                    <label for="product_select">Select Product</label>
                    <select id="product_select">
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>" 
                                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-price="<?php echo $product['price']; ?>"
                                    data-quantity="<?php echo $product['quantity']; ?>">
                                <?php echo htmlspecialchars($product['name'] . ' - ₹' . number_format($product['price'], 2) . ' (Stock: ' . $product['quantity'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-secondary" id="addProductBtn">Add Product</button>
                </div>
                
                <div class="bill-items-container">
                    <table class="data-table" id="billItemsTable">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="billItemsBody">
                            <tr id="noItemsRow">
                                <td colspan="5" class="text-center">No items added yet</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="bill-summary-section">
                <h2>Bill Summary</h2>
                <div class="bill-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">₹0.00</span>
                    </div>
                    <div class="form-group">
                        <label for="tax_rate">Tax Rate (%)</label>
                        <input type="number" id="tax_rate" name="tax_rate" step="0.01" min="0" value="0" onchange="calculateTotal()">
                    </div>
                    <div class="summary-row">
                        <span>Tax Amount:</span>
                        <span id="tax_amount">₹0.00</span>
                    </div>
                    <div class="form-group">
                        <label for="discount">Discount (₹)</label>
                        <input type="number" id="discount" name="discount" step="0.01" min="0" value="0" onchange="calculateTotal()">
                    </div>
                    <div class="summary-row total-row">
                        <span><strong>Total Amount:</strong></span>
                        <span id="final_amount"><strong>₹0.00</strong></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method *</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Online">Online</option>
                        <option value="WaafiPay">WaafiPay (Pay later)</option>
                    </select>
                </div>
                
                
                <input type="hidden" name="items" id="itemsJson">
                <button type="submit" name="create_bill" class="btn btn-primary btn-large">Create Bill</button>
            </div>
        </div>
    </form>
</div>

<script>
let billItems = [];

document.getElementById('addProductBtn').addEventListener('click', function() {
    const select = document.getElementById('product_select');
    const option = select.options[select.selectedIndex];
    
    if (!option.value) {
        alert('Please select a product');
        return;
    }
    
    const productId = option.value;
    const productName = option.getAttribute('data-name');
    const productPrice = parseFloat(option.getAttribute('data-price'));
    const availableQuantity = parseInt(option.getAttribute('data-quantity'));
    
    // Check if product already added
    const existingItem = billItems.find(item => item.product_id == productId);
    if (existingItem) {
        if (existingItem.quantity >= availableQuantity) {
            alert('Maximum available quantity reached for this product');
            return;
        }
        existingItem.quantity++;
        existingItem.subtotal = existingItem.quantity * existingItem.price;
    } else {
        billItems.push({
            product_id: productId,
            product_name: productName,
            price: productPrice,
            quantity: 1,
            subtotal: productPrice
        });
    }
    
    updateBillItemsTable();
    calculateTotal();
    select.selectedIndex = 0;
});

function removeItem(index) {
    billItems.splice(index, 1);
    updateBillItemsTable();
    calculateTotal();
}

function updateQuantity(index, change) {
    const item = billItems[index];
    const newQuantity = item.quantity + change;
    
    if (newQuantity < 1) {
        removeItem(index);
        return;
    }
    
    // Check available quantity (you might want to fetch this from server)
    item.quantity = newQuantity;
    item.subtotal = item.quantity * item.price;
    updateBillItemsTable();
    calculateTotal();
}

function updateBillItemsTable() {
    const tbody = document.getElementById('billItemsBody');
    tbody.innerHTML = '';
    
    if (billItems.length === 0) {
        tbody.innerHTML = '<tr id="noItemsRow"><td colspan="5" class="text-center">No items added yet</td></tr>';
        return;
    }
    
    billItems.forEach((item, index) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${item.product_name}</td>
            <td>₹${item.price.toFixed(2)}</td>
            <td>
                <button type="button" onclick="updateQuantity(${index}, -1)" class="btn btn-sm">-</button>
                <span style="margin: 0 10px;">${item.quantity}</span>
                <button type="button" onclick="updateQuantity(${index}, 1)" class="btn btn-sm">+</button>
            </td>
            <td>₹${item.subtotal.toFixed(2)}</td>
            <td><button type="button" onclick="removeItem(${index})" class="btn btn-sm btn-danger">Remove</button></td>
        `;
        tbody.appendChild(row);
    });
    
    // Update hidden input
    document.getElementById('itemsJson').value = JSON.stringify(billItems);
}

function calculateTotal() {
    const subtotal = billItems.reduce((sum, item) => sum + item.subtotal, 0);
    const taxRate = parseFloat(document.getElementById('tax_rate').value) || 0;
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    
    const taxAmount = (subtotal * taxRate) / 100;
    const finalAmount = subtotal + taxAmount - discount;
    
    document.getElementById('subtotal').textContent = '₹' + subtotal.toFixed(2);
    document.getElementById('tax_amount').textContent = '₹' + taxAmount.toFixed(2);
    document.getElementById('final_amount').innerHTML = '<strong>₹' + finalAmount.toFixed(2) + '</strong>';
}

document.getElementById('billForm').addEventListener('submit', function(e) {
    if (billItems.length === 0) {
        e.preventDefault();
        alert('Please add at least one product to the bill');
        return false;
    }
    
    // Update items JSON before submit
    document.getElementById('itemsJson').value = JSON.stringify(billItems);
});
</script>

<?php require_once 'includes/footer.php'; ?>
