# Electronic Billing System

A simple, beginner-friendly Electronic Billing System built with PHP, MySQL, HTML, CSS, and JavaScript. This system allows businesses to manage customers, products, generate bills, and track sales.

## Features

- **User Authentication**: Secure login system for admin access
- **Customer Management**: Add, view, edit, and delete customers
- **Product Management**: Manage products with price and quantity tracking
- **Bill Generation**: Create bills with multiple products, tax calculation, and discounts
- **Invoice Display**: Professional invoice view with print functionality
- **Reports**: View all bills, daily sales reports, and customer-wise billing history
- **Payment Tracking**: Record payment methods (Cash, Card, Online, WaafiPay)
- **Online Payment**: WaafiPay integration for mobile wallet payments
- **Admin Profile**: Manage admin details, change password, and create new users

## Technology Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: MySQL
- **Server**: XAMPP / WAMP

## Installation & Setup

### Prerequisites

- XAMPP or WAMP server installed
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Step 1: Clone/Download the Project

1. Download or clone this project to your web server directory:
   - For XAMPP: `C:\xampp\htdocs\billing-system`
   - For WAMP: `C:\wamp64\www\billing-system`

### Step 2: Database Setup

1. Start XAMPP/WAMP and ensure Apache and MySQL services are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the `database.sql` file:
   - Click on "Import" tab
   - Choose file: `database.sql`
   - Click "Go" to import
4. Import the `database_update.sql` file to add payment features:
   - Click on "Import" tab again
   - Choose file: `database_update.sql`
   - Click "Go" to import
5. Import the `database_profile_update.sql` file to add profile features:
   - Click on "Import" tab again
   - Choose file: `database_profile_update.sql`
   - Click "Go" to import

Alternatively, you can run the SQL files directly:
```sql
-- Open MySQL command line or phpMyAdmin SQL tab
-- Copy and paste the contents of database.sql
-- Then copy and paste the contents of database_update.sql
-- Then copy and paste the contents of database_profile_update.sql
```

### Step 3: Database Configuration

1. Open `config/db.php`
2. Update database credentials if needed (default XAMPP settings):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // Empty for XAMPP default
   define('DB_NAME', 'billing_system');
   ```

### Step 4: Access the Application

1. Open your web browser
2. Navigate to: `http://localhost/billing-system/login.php`
3. Login with default credentials:
   - **Username**: `admin`
   - **Password**: `admin123`

**Important**: Change the default password after first login for security!

## Project Structure

```
billing-system/
├── config/
│   ├── db.php              # Database configuration
│   └── session.php         # Session management
├── includes/
│   ├── header.php          # Common header
│   └── footer.php          # Common footer
├── assets/
│   ├── css/
│   │   └── style.css       # Main stylesheet
│   └── js/
│       └── main.js         # JavaScript functions
├── login.php               # Login page
├── dashboard.php           # Main dashboard
├── customers.php           # Customer management
├── products.php            # Product management
├── create_bill.php         # Bill creation page
├── invoice.php             # Invoice display/print
├── reports.php             # Reports and bills list
├── paynow.php              # Payment processing page
├── profile.php             # Admin profile management
├── logout.php              # Logout handler
├── database.sql            # Database schema
├── database_update.sql      # Payment system updates
├── database_profile_update.sql # Profile system updates
└── README.md               # This file
```

## Database Schema

### Tables

1. **users**: Stores admin login credentials
2. **customers**: Customer information
3. **products**: Product details with price and quantity
4. **bills**: Bill/invoice records
5. **bill_items**: Individual items in each bill
6. **payments**: Payment information for bills

### Relationships

- `bills.customer_id` → `customers.id`
- `bill_items.bill_id` → `bills.id`
- `bill_items.product_id` → `products.id`
- `payments.bill_id` → `bills.id`

## Usage Guide

### 1. Customer Management

- Navigate to **Customers** from the menu
- Click "Add Customer" to add new customers
- Use "Edit" to modify customer details
- Use "Delete" to remove customers (only if no bills exist)

### 2. Product Management

- Navigate to **Products** from the menu
- Add products with name, price, and quantity
- Edit products to update information
- Delete products (only if not used in bills)

### 3. Creating a Bill

1. Go to **Create Bill**
2. Select a customer
3. Add products to the bill:
   - Select a product from dropdown
   - Click "Add Product"
   - Adjust quantities using +/- buttons
4. Set tax rate and discount (optional)
5. Select payment method
6. Click "Create Bill"
7. View/Print the generated invoice

### 4. Viewing Reports

- Navigate to **Reports**
- Filter bills by:
  - All bills
  - Today's bills
  - Specific date
  - By customer
- View statistics and bill details
- Click "View Invoice" to see full invoice

### 5. Printing Invoices

- Open any invoice from Reports or Dashboard
- Click "Print Invoice" button
- Use browser's print dialog to print or save as PDF

### 6. Online Payment (WaafiPay)

1. From Reports or Invoice page, click "Pay Now" button
2. Enter your phone number (mobile money account)
3. Click "Pay Now" to process payment
4. Payment status will be updated automatically
5. View payment status on invoice and reports

### 7. Admin Profile Management

1. Navigate to **Profile** from the menu
2. **Update Profile**: Edit your username, full name, email, and phone
3. **Change Password**: Update your password (requires current password)
4. **Create New User**: Add new admin users to the system
5. **Manage Users**: View all users and delete users (except your own account)

## Default Login Credentials

- **Username**: `admin`
- **Password**: `admin123`

**⚠️ Security Note**: Change the default password immediately after first login!

## Features Explained

### Bill Number Generation
- Format: `BILL-YYYYMMDD-XXXX`
- Example: `BILL-20241215-0001`
- Automatically generated for each bill

### Tax Calculation
- Tax is calculated as a percentage of subtotal
- Formula: `Tax Amount = (Subtotal × Tax Rate) / 100`

### Final Amount Calculation
- Formula: `Final Amount = Subtotal + Tax - Discount`

### Stock Management
- Product quantities are automatically reduced when bills are created
- Only products with quantity > 0 are shown in bill creation

## Troubleshooting

### Database Connection Error
- Check if MySQL service is running
- Verify database credentials in `config/db.php`
- Ensure database `billing_system` exists

### Login Not Working
- Default password hash might need regeneration
- Run this SQL to reset password:
  ```sql
  UPDATE users SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE username = 'admin';
  ```
  This sets password to: `admin123`

### Page Not Found (404)
- Check if files are in correct directory
- Verify Apache is running
- Check URL path matches folder structure

### Session Issues
- Ensure `session.php` is included in all pages
- Check PHP session configuration
- Clear browser cookies if needed

## Security Considerations

1. **Change Default Password**: Update admin password immediately
2. **Database Security**: Use strong MySQL root password in production
3. **Input Validation**: All user inputs are sanitized using prepared statements
4. **Session Management**: Sessions are properly managed and destroyed on logout
5. **SQL Injection Protection**: All queries use prepared statements

## Payment Integration (WaafiPay)

The system includes WaafiPay integration for mobile wallet payments. To configure:

1. Update payment credentials in `paynow.php`:
   - `merchantUid`: Your WaafiPay merchant ID
   - `apiUserId`: Your WaafiPay API user ID
   - `apiKey`: Your WaafiPay API key

2. Test the payment flow:
   - Create a bill
   - Click "Pay Now" on invoice or reports
   - Enter phone number
   - Process payment

**Note**: Make sure to use test credentials for development and production credentials for live environment.

## Future Enhancements

- User role management (Admin, Staff, etc.)
- Email invoice functionality
- Barcode scanning for products
- Advanced reporting with charts
- Multi-currency support
- Receipt templates customization
- Backup and restore functionality
- Multiple payment gateway support

## System Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Apache**: 2.4 or higher
- **Browser**: Modern browser (Chrome, Firefox, Edge, Safari)

## License

This project is created for educational purposes. Feel free to use and modify as needed.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review the code comments
3. Verify database setup
4. Check PHP error logs

## Author

Created as a beginner-friendly Electronic Billing System for college projects and learning purposes.

---

**Note**: This is a simple billing system suitable for small businesses or educational purposes. For production use, consider additional security measures and features.
