# Data-Hub - AI Datasets & Data Cleaning Marketplace

## University Mini-Project

A B2B marketplace for AI Datasets and Data Cleaning Services built with pure vanilla PHP, HTML5, CSS3, and JavaScript.

## Technical Stack

- **Backend**: Pure Vanilla PHP with OOP
- **Database**: MySQL with PDO (prepared statements only)
- **Frontend**: HTML5, CSS3, Tailwind CSS (CDN), Vanilla JavaScript
- **API**: JSON-only responses using Fetch API
- **File Upload**: Mandatory dataset file uploads

## Project Structure

```
/
├── api/             # PHP API endpoints (JSON responses)
│   ├── auth.php     # Authentication (login, register, logout)
│   ├── datasets.php # Dataset CRUD operations
│   ├── orders.php   # Order management
│   └── tickets.php  # Data cleaning service tickets
├── config/          # Configuration
│   └── db.php       # PDO database connection
├── models/          # PHP Model Classes
│   ├── User.php     # User management
│   ├── Dataset.php  # Dataset operations
│   ├── Category.php # Category management
│   ├── Order.php    # Order processing
│   └── Ticket.php   # Service tickets
├── public/          # Frontend files
│   ├── index.html   # Main application (Tailwind CSS)
│   └── app.js       # Fetch API logic
├── uploads/         # File storage for datasets
└── database.sql     # Database schema and sample data
```

## Installation Instructions

### 1. Database Setup

1. Import the database schema:
   ```sql
   mysql -u root -p < database.sql
   ```

2. Verify the database `data_hub` is created with all tables.

### 2. Web Server Configuration

Make sure your web server (Apache/Nginx) is configured to serve files from the `public/` directory as the web root.

### 3. Access the Application

Open your browser and navigate to:
```
http://localhost/dataset/public/
```

## Test Credentials

### Admin Account
- **Email**: admin@datahub.com
- **Password**: admin123

### Client Account
- **Email**: client@datahub.com
- **Password**: client123

## Features

### Client Features
- User registration and login
- Browse datasets with dynamic filtering (category, price range, search)
- View dataset details and samples
- Place orders for datasets
- Request data cleaning services
- View order history and service requests

### Admin Features
- Complete dashboard with statistics
- Manage datasets (create, edit, delete) with file uploads
- Manage user orders and update status
- View and manage data cleaning service tickets
- User management

## API Endpoints

### Authentication
- `POST /api/auth.php?action=register` - User registration
- `POST /api/auth.php?action=login` - User login
- `GET /api/auth.php?action=logout` - User logout
- `GET /api/auth.php?action=check` - Check authentication status

### Datasets
- `GET /api/datasets.php?action=list` - List datasets with filtering
- `GET /api/datasets.php?action=get&id={id}` - Get dataset details
- `POST /api/datasets.php?action=create` - Create dataset (admin only)
- `POST /api/datasets.php?action=upload` - Upload dataset file
- `GET /api/datasets.php?action=categories` - Get categories

### Orders
- `POST /api/orders.php?action=create` - Create order
- `GET /api/orders.php?action=user_orders` - Get user orders
- `GET /api/orders.php?action=list` - Get all orders (admin)
- `PUT /api/orders.php?action=update_status` - Update order status (admin)

### Tickets
- `POST /api/tickets.php?action=create` - Create service ticket
- `GET /api/tickets.php?action=user_tickets` - Get user tickets
- `GET /api/tickets.php?action=list` - Get all tickets (admin)
- `PUT /api/tickets.php?action=update_status` - Update ticket status (admin)

## File Upload Support

Supported file formats:
- CSV (.csv)
- JSON (.json)
- Excel (.xlsx, .xls)
- Text (.txt)
- ZIP archives (.zip)

Maximum file size: 50MB

## Security Features

- PDO with prepared statements (SQL injection protection)
- Password hashing with PHP's `password_hash()`
- Session-based authentication
- File upload validation
- Input sanitization and validation

## Browser Compatibility

The application is compatible with all modern browsers:
- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Troubleshooting

### Console Errors
If you see console errors related to `/hybridaction/` or `copilot.b68e6a51.js`, these are from browser extensions or other localhost services and do not affect the Data-Hub application.

### Common Issues

1. **404 Errors**: Ensure you're accessing `/public/` directory
2. **Database Connection**: Check MySQL credentials in `config/db.php`
3. **File Uploads**: Verify `uploads/` directory has write permissions
4. **Session Issues**: Ensure PHP sessions are enabled on server

## Development Notes

- No external frameworks used (pure vanilla tech stack)
- All API responses are JSON format only
- Uses modern JavaScript Fetch API for AJAX requests
- Responsive design with Tailwind CSS
- Object-oriented PHP with proper MVC-like structure
