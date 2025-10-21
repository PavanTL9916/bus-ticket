<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Get available buses
try {
    $stmt = $pdo->query("
        SELECT s.*, b.bus_name, b.bus_number, r.from_location, r.to_location 
        FROM schedules s 
        JOIN buses b ON s.bus_id = b.bus_id 
        JOIN routes r ON s.route_id = r.route_id 
        WHERE s.journey_date >= CURDATE() 
        ORDER BY s.journey_date, s.departure_time
    ");
    $buses = $stmt->fetchAll();
} catch(PDOException $e) {
    $buses = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Ticket Booking System</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Bus Ticket Booking System</h1>
            <nav>
                <ul>
                    <li><a href="#" class="active">Home</a></li>
                    <li><a href="#booking">Book Tickets</a></li>
                    <li><a href="#schedule">Schedule</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
                <div class="user-menu">
                    <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
            </nav>
        </header>

        <main>
            <section id="booking" class="booking-section">
                <h2>Book Your Bus Ticket</h2>
                <form id="bookingForm" action="process_booking.php" method="POST">
                    <div class="form-group">
                        <label for="from">From:</label>
                        <select id="from" name="from" required>
                            <option value="">Select Departure City</option>
                            <?php
                            $locations = array_unique(array_column($buses, 'from_location'));
                            foreach ($locations as $location) {
                                echo "<option value='$location'>$location</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="to">To:</label>
                        <select id="to" name="to" required>
                            <option value="">Select Arrival City</option>
                            <?php
                            $locations = array_unique(array_column($buses, 'to_location'));
                            foreach ($locations as $location) {
                                echo "<option value='$location'>$location</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date">Date of Journey:</label>
                        <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="passengers">Number of Passengers:</label>
                        <input type="number" id="passengers" name="passengers" min="1" max="6" required>
                    </div>
                    <button type="submit" class="btn-search">Search Buses</button>
                </form>
            </section>

            <section id="bus-results" class="bus-results">
                <h2>Available Buses</h2>
                <?php foreach ($buses as $bus): ?>
                <div class="bus-card">
                    <div class="bus-info">
                        <h3><?php echo htmlspecialchars($bus['bus_name']); ?></h3>
                        <p>Bus Number: <?php echo htmlspecialchars($bus['bus_number']); ?></p>
                        <p>From: <?php echo htmlspecialchars($bus['from_location']); ?></p>
                        <p>To: <?php echo htmlspecialchars($bus['to_location']); ?></p>
                        <p>Departure: <?php echo date('h:i A', strtotime($bus['departure_time'])); ?></p>
                        <p>Arrival: <?php echo date('h:i A', strtotime($bus['arrival_time'])); ?></p>
                        <p>Available Seats: <?php echo $bus['available_seats']; ?></p>
                    </div>
                    <div class="bus-price">
                        ₹<?php echo number_format($bus['price'], 2); ?>
                    </div>
                    <button class="btn-book" onclick="bookTicket(<?php echo $bus['schedule_id']; ?>, <?php echo $bus['price']; ?>)">Book Now</button>
                </div>
                <?php endforeach; ?>
            </section>
        </main>

        <footer>
            <p>&copy; 2024 Bus Ticket Booking System. All rights reserved.</p>
        </footer>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Payment Details</h2>
            <form id="payment-form">
                <div class="form-group">
                    <label for="card-number">Card Number:</label>
                    <input type="text" id="card-number" required>
                </div>
                <div class="form-group">
                    <label for="card-expiry">Expiry Date:</label>
                    <input type="text" id="card-expiry" placeholder="MM/YY" required>
                </div>
                <div class="form-group">
                    <label for="card-cvc">CVC:</label>
                    <input type="text" id="card-cvc" required>
                </div>
                <button type="submit" class="btn-pay">Pay Now</button>
            </form>
        </div>
    </div>

    <script>
        // Initialize Stripe
        const stripe = Stripe('your_publishable_key');
        let currentScheduleId = null;
        let currentPrice = 0;

        // Modal functionality
        const modal = document.getElementById('paymentModal');
        const closeBtn = document.getElementsByClassName('close')[0];

        function bookTicket(scheduleId, price) {
            currentScheduleId = scheduleId;
            currentPrice = price;
            modal.style.display = 'block';
        }

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Handle payment form submission
        document.getElementById('payment-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            try {
                const response = await fetch('process_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        scheduleId: currentScheduleId,
                        amount: currentPrice
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    alert('Payment successful! Your ticket has been booked.');
                    window.location.reload();
                } else {
                    alert('Payment failed. Please try again.');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            }
        });
    </script>
</body>
</html> 