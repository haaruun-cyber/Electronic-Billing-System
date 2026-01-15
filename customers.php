<?php
/**
 * Customers Management Page
 * Handles CRUD operations for customers
 */

$pageTitle = 'Customers';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action == 'add') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $address = trim($_POST['address'] ?? '');
            
            if (!empty($name)) {
                $stmt = $conn->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $name, $phone, $email, $address);
                
                if ($stmt->execute()) {
                    $message = 'Customer added successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error adding customer!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        } elseif ($action == 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $address = trim($_POST['address'] ?? '');
            
            if ($id > 0 && !empty($name)) {
                $stmt = $conn->prepare("UPDATE customers SET name=?, phone=?, email=?, address=? WHERE id=?");
                $stmt->bind_param("ssssi", $name, $phone, $email, $address, $id);
                
                if ($stmt->execute()) {
                    $message = 'Customer updated successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error updating customer!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        } elseif ($action == 'delete') {
            $id = intval($_POST['id'] ?? 0);
            
            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM customers WHERE id=?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $message = 'Customer deleted successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error deleting customer!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// Get customer for editing
$editCustomer = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editCustomer = $result->fetch_assoc();
    $stmt->close();
}

// Get all customers
$customers = [];
$result = $conn->query("SELECT * FROM customers ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Customer Management</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <div class="content-grid">
        <div class="form-section">
            <h2><?php echo $editCustomer ? 'Edit Customer' : 'Add New Customer'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $editCustomer ? 'edit' : 'add'; ?>">
                <?php if ($editCustomer): ?>
                    <input type="hidden" name="id" value="<?php echo $editCustomer['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="name">Name *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo htmlspecialchars($editCustomer['name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" 
                           value="<?php echo htmlspecialchars($editCustomer['phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($editCustomer['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($editCustomer['address'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $editCustomer ? 'Update Customer' : 'Add Customer'; ?>
                </button>
                <?php if ($editCustomer): ?>
                    <a href="customers.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="table-section">
            <h2>Customer List</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No customers found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['id']; ?></td>
                                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                    <td>
                                        <a href="customers.php?edit=<?php echo $customer['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this customer?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $customer['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
