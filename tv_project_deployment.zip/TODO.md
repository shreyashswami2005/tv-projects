# TODO: Add Finance Feature to Customer Management

## Pending Tasks
- [x] Create payments table in database for tracking customer payments
- [x] Add "Finance" button to each customer row in customers.php Actions column
- [x] Create finance control modal in customers.php with:
  - Financial summary display (total billed, paid, pending, credit balance)
  - Form to record new payments (amount, notes)
  - Payment history table showing past payments
- [x] Implement PHP backend logic for recording payments:
  - Insert payment record into payments table
  - Update customer credit_balance (subtract payment amount)
  - Validate payment amount (positive, not exceeding credit if needed)
- [x] Add JavaScript for modal functionality (open/close, form submission)
- [x] Test the finance feature:
  - Add payment to customer with credit
  - Verify credit balance updates correctly
  - Check payment history displays
  - Ensure modal works on mobile
