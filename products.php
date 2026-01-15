<?php
/**
 * Products Management Page
 * Handles CRUD operations for products
 */

$pageTitle = 'Products';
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
            $price = floatval($_POST['price'] ?? 0);
            $quantity = intval($_POST['quantity'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            
            if (!empty($name) && $price > 0) {
                $stmt = $conn->prepare("INSERT INTO products (name, price, quantity, description) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sdis", $name, $price, $quantity, $description);
                
                if ($stmt->execute()) {
                    $message = 'Product added successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error adding product!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        } elseif ($action == 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $quantity = intval($_POST['quantity'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            
            if ($id > 0 && !empty($name) && $price > 0) {
                $stmt = $conn->prepare("UPDATE products SET name=?, price=?, quantity=?, description=? WHERE id=?");
                $stmt->bind_param("sdisi", $name, $price, $quantity, $description, $id);
                
                if ($stmt->execute()) {
                    $message = 'Product updated successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error updating product!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        } elseif ($action == 'delete') {
            $id = intval($_POST['id'] ?? 0);
            
            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $message = 'Product deleted successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error deleting product!';
                    $messageType = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// Get product for editing
$editProduct = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editProduct = $result->fetch_assoc();
    $stmt->close();
}

// Get all products
$products = [];
$result = $conn->query("SELECT * FROM products ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Product Management</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <div class="content-grid">
        <div class="form-section">
            <h2><?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $editProduct ? 'edit' : 'add'; ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo htmlspecialchars($editProduct['name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="price">Price (₹) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required 
                           value="<?php echo $editProduct['price'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="quantity">Quantity *</label>
                    <input type="number" id="quantity" name="quantity" min="0" required 
                           value="<?php echo $editProduct['quantity'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($editProduct['description'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
                </button>
                <?php if ($editProduct): ?>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="table-section">
            <h2>Product List</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No products found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>₹<?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['quantity']; ?></td>
                                    <td>
                                        <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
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
