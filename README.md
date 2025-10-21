# Bus Ticket Booking System

A modern web application for booking bus tickets with secure payment integration using Stripe.

## Features

- User authentication (login/register)
- Bus search with filters
- Real-time seat availability
- Secure payment processing with Stripe
- Booking history
- Responsive design

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer
- Stripe account for payment processing

## Installation

1. Clone the repository:
```bash
git clone https://github.com/yourusername/bus-booking-system.git
cd bus-booking-system
```

2. Install PHP dependencies:
```bash
composer install
```

3. Create a MySQL database and import the schema:
```bash
mysql -u your_username -p
CREATE DATABASE bus_booking;
exit;
mysql -u your_username -p bus_booking < database.sql
```

4. Configure the database connection:
   - Open `config.php`
   - Update the database credentials with your own

5. Set up Stripe:
   - Sign up for a Stripe account at https://stripe.com
   - Get your API keys from the Stripe Dashboard
   - Update the Stripe publishable key in `index.php`
   - Update the Stripe secret key in `process_payment.php`

6. Configure your web server:
   - Point your web server's document root to the project directory
   - Ensure PHP has write permissions for session handling

## Usage

1. Start your web server
2. Access the application through your web browser
3. Register a new account or login with existing credentials
4. Search for available buses
5. Select a bus and proceed with booking
6. Complete the payment process

## Security Considerations

- All passwords are hashed using PHP's password_hash() function
- SQL injection is prevented using prepared statements
- XSS attacks are prevented by escaping output
- CSRF protection is implemented for forms
- Secure session handling
- HTTPS is required for payment processing

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a new Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support, please open an issue in the GitHub repository or contact the maintainers. 