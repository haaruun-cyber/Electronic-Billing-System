<?php
/**
 * Admin Profile Page
 * Handles admin profile management, password change, and user creation
 */

$pageTitle = 'Admin Profile';
require_once 'includes/header.php';
require_once 'config/db.php';

$conn = getDBConnection();
$message = '';
$messageType = '';
$currentUserId = getCurrentUserId();

// Get current user details
$currentUser = null;
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();
$stmt->close();

if (!$currentUser) {
    header('Location: logout.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action == 'update_profile') {
            // Update profile details
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $username = trim($_POST['username'] ?? '');
            
            if (!empty($username)) {
                // Check if username is already taken by another user
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $check_stmt->bind_param("si", $username, $currentUserId);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $check_stmt->close();
                
                if ($check_result->num_rows > 0) {
                    $message = 'Username already exists! Please choose another.';
                    $messageType = 'error';
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, phone = ? WHERE id = ?");
                    $stmt->bind_param("ssssi", $username, $full_name, $email, $phone, $currentUserId);
                    
                    if ($stmt->execute()) {
                        // Update session username if changed
                        if ($username != $currentUser['username']) {
                            $_SESSION['username'] = $username;
                        }
                        
                        $message = 'Profile updated successfully!';
                        $messageType = 'success';
                        
                        // Refresh user data
                        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->bind_param("i", $currentUserId);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $currentUser = $result->fetch_assoc();
                        $stmt->close();
                    } else {
                        $message = 'Error updating profile!';
                        $messageType = 'error';
                    }
                    // $stmt->close();
                }
            }
        } elseif ($action == 'change_password') {
            // Change password
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $message = 'Please fill in all password fields!';
                $messageType = 'error';
            } elseif ($new_password != $confirm_password) {
                $message = 'New password and confirm password do not match!';
                $messageType = 'error';
            } elseif (strlen($new_password) < 6) {
                $message = 'Password must be at least 6 characters long!';
                $messageType = 'error';
            } else {
                // Verify current password
                if (password_verify($current_password, $currentUser['password'])) {
                    // Hash new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hashed_password, $currentUserId);
                    
                    if ($stmt->execute()) {
                        $message = 'Password changed successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Error changing password!';
                        $messageType = 'error';
                    }
                    $stmt->close();
                } else {
                    $message = 'Current password is incorrect!';
                    $messageType = 'error';
                }
            }
        } elseif ($action == 'create_user') {
            // Create new user
            $username = trim($_POST['new_username'] ?? '');
            $password = $_POST['create_new_password'] ?? '';
            $confirm_password = $_POST['confirm_new_password'] ?? '';
            $full_name = trim($_POST['new_full_name'] ?? '');
            $email = trim($_POST['new_email'] ?? '');
            $phone = trim($_POST['new_phone'] ?? '');
            
            if (empty($username) || empty($password)) {
                $message = 'Username and password are required!';
                $messageType = 'error';
            } elseif ($password != $confirm_password) {
                $message = 'Password and confirm password do not match!';
                $messageType = 'error';
            } elseif (strlen($password) < 6) {
                $message = 'Password must be at least 6 characters long!';
                $messageType = 'error';
            } else {
                // Check if username exists
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_stmt->bind_param("s", $username);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                $check_stmt->close();
                
                if ($check_result->num_rows > 0) {
                    $message = 'Username already exists! Please choose another.';
                    $messageType = 'error';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $username, $hashed_password, $full_name, $email, $phone);
                    
                    if ($stmt->execute()) {
                        $message = 'New user created successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Error creating user!';
                        $messageType = 'error';
                    }
                    $stmt->close();
                }
            }
        } elseif ($action == 'delete_user') {
            // Delete user
            $user_id = intval($_POST['user_id'] ?? 0);
            
            if ($user_id > 0 && $user_id != $currentUserId) {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $message = 'User deleted successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Error deleting user!';
                    $messageType = 'error';
                }
                $stmt->close();
            } else {
                $message = 'Cannot delete your own account!';
                $messageType = 'error';
            }
        }
    }
}

// Get all users for listing (refresh after actions)
$allUsers = [];
$result = $conn->query("SELECT id, username, full_name, email, phone, created_at FROM users ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $allUsers[] = $row;
}

closeDBConnection($conn);
?>
<div class="page-content">
    <h1>Admin Profile</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <div class="profile-container">
        <!-- Profile Information Section -->
        <div class="profile-section">
            <h2>My Profile</h2>
            <div class="profile-card">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($currentUser['username'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($currentUser['full_name'] ?? ''); ?>"
                               placeholder="Enter your full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>"
                               placeholder="Enter your email">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>"
                               placeholder="Enter your phone number">
                    </div>
                    
                    <div class="profile-info">
                        <p><strong>Account Created:</strong> <?php echo date('d M Y, h:i A', strtotime($currentUser['created_at'])); ?></p>
                        <?php if ($currentUser['updated_at']): ?>
                            <p><strong>Last Updated:</strong> <?php echo date('d M Y, h:i A', strtotime($currentUser['updated_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Section -->
        <div class="profile-section">
            <h2>Change Password</h2>
            <div class="profile-card">
                <form method="POST" action="" id="changePasswordForm">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password *</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password *</label>
                        <input type="password" id="new_password" name="new_password" required minlength="6">
                        <small>Password must be at least 6 characters long</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Create New User Section -->
    <div class="profile-section">
        <h2>Create New User</h2>
        <div class="profile-card">
            <form method="POST" action="" id="createUserForm">
                <input type="hidden" name="action" value="create_user">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_username">Username *</label>
                        <input type="text" id="new_username" name="new_username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_full_name">Full Name</label>
                        <input type="text" id="new_full_name" name="new_full_name" 
                               placeholder="Enter full name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_email">Email</label>
                        <input type="email" id="new_email" name="new_email" 
                               placeholder="Enter email">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_phone">Phone</label>
                        <input type="text" id="new_phone" name="new_phone" 
                               placeholder="Enter phone number">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">Password *</label>
                        <input type="password" id="create_new_password" name="create_new_password" required minlength="6">
                        <small>Password must be at least 6 characters long</small>
                    </div>
                    
                    
                    <div class="form-group">
                        <label for="confirm_new_password">Confirm Password *</label>
                        <input type="password" id="confirm_new_password" name="confirm_new_password" required minlength="6">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Create User</button>
            </form>
        </div>
    </div>
    
    <!-- Users List Section -->
    <div class="profile-section">
        <h2>All Users</h2>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allUsers)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No users found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($allUsers as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($user['username']); ?>
                                    <?php if ($user['id'] == $currentUserId): ?>
                                        <span class="badge badge-primary">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['id'] != $currentUserId): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone!');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Current User</span>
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

<script>
// Password confirmation validation
document.getElementById('changePasswordForm')?.addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('New password and confirm password do not match!');
        return false;
    }
});

document.getElementById('createUserForm')?.addEventListener('submit', function(e) {
    const newPassword = document.getElementById('create_new_password').value;
    const confirmPassword = document.getElementById('confirm_new_password').value;
    
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Password and confirm password do not match!');
        return false;
    }
});
</script>

<style>
.profile-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-bottom: 32px;
}

.profile-section {
    margin-bottom: 32px;
}

.profile-section h2 {
    color: #0F172A;
    margin-bottom: 20px;
    border-bottom: 2px solid #CBD5E1;
    padding-bottom: 12px;
    font-size: 18px;
    font-weight: 600;
}

.profile-card {
    background: #F8FAFC;
    padding: 24px;
    border-radius: 12px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
}

.profile-info {
    background: #FFFFFF;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
    font-size: 13px;
    color: #475569;
    border: 1px solid #CBD5E1;
}

.profile-info p {
    margin: 6px 0;
    font-size: 13px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    margin-left: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-primary {
    background: #DBEAFE;
    color: #2563EB;
}

.text-muted {
    color: #94A3B8;
    font-style: italic;
    font-size: 13px;
}

@media (max-width: 968px) {
    .profile-container {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
