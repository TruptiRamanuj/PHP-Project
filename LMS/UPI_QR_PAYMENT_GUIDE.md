# UPI QR Code Payment System - Complete Guide

## ✅ Your System is Already Implemented!

Great news! Your LMS already has a fully functional UPI QR code payment system that dynamically generates QR codes based on course prices. Here's how it works:

## 🔄 How It Works

### 1. Dynamic Price Fetching
```php
// Fetches course price from database
$amount = (float)$course['price'];
$final_amount = $amount; // After any coupon discounts
```

### 2. UPI URL Generation
```php
// Creates UPI payment link with exact amount
$upi_url = "upi://pay?pa=learnhub@lms&pn=LearnHub%20LMS&am=1599.00&cu=INR&tn=Course%3A%20Node.js%20-%20Order%23abc123";
```

### 3. QR Code Generation
```php
// Converts UPI URL to QR code image
$qr_code_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($upi_url);
```

### 4. Display on Payment Page
The QR code is displayed with:
- Exact amount to pay (₹1,599, ₹999, etc.)
- UPI ID details
- Transaction note with course name
- Manual transaction ID verification form

## 📋 Complete Implementation Details

### File: `student/payment.php`

**Lines 24-40:** Price Calculation
```php
// Get course price from database
$amount = (float)$course['price'];
if ($amount < 0) $amount = 0;

$discount = 0;
$final_amount = $amount;

// Apply coupon if provided
if ($coupon && $amount > 0) {
    $result = apply_coupon($conn, $coupon, $amount);
    if ($result['valid']) {
        $discount = $amount - $result['final'];
        $final_amount = $result['final'];
        if ($final_amount < 0) $final_amount = 0;
    }
}
```

**Lines 50-63:** QR Code Generation
```php
// Your UPI details (change these to your actual UPI)
$upi_id = "learnhub@lms"; // Your UPI ID
$upi_name = "LearnHub LMS"; // Your business name
$upi_note = "Course: " . $course['title'] . " - Order #" . uniqid();

// Format amount with 2 decimal places
$formatted_amount = number_format($final_amount, 2, '.', '');

// Build UPI URL
$upi_url = "upi://pay?pa=" . urlencode($upi_id) . 
                    "&pn=" . urlencode($upi_name) . 
                    "&am=" . $formatted_amount . 
                    "&cu=INR" . 
                    "&tn=" . urlencode($upi_note);

// Generate QR code
$qr_code_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($upi_url) . "&choe=UTF-8";
```

**Lines 118-153:** QR Code Display
```html
<!-- UPI QR Code Payment Section -->
<h5>Scan to Pay ₹<?= number_format($final_amount, 2) ?></h5>
<img src="<?= $qr_code_url ?>" alt="UPI Payment QR Code">

<!-- QR Code Details -->
UPI ID: <?= e($upi_id) ?>
Amount: ₹<?= number_format($final_amount, 2) ?>
Note: <?= e($upi_note) ?>

<!-- Manual Verification Form -->
<form action="process_payment.php" method="POST">
    <input type="hidden" name="course_id" value="<?= $course_id ?>">
    <input type="hidden" name="amount" value="<?= $final_amount ?>">
    <input type="text" name="payment_id" placeholder="Transaction ID" required>
    <button type="submit">Verify Payment</button>
</form>
```

## 🧪 How to Test

### Step 1: Access Payment Page
Go to any course and click "Pay & Enroll", or directly visit:
```
http://localhost/lms/student/payment.php?course_id=1
```

### Step 2: Verify Dynamic Amount
- Check that the page shows the correct course price
- For Course 1 (PHP), it should show ₹1,499
- For Course 3 (HTML/CSS/JS), it should show ₹999

### Step 3: Test QR Code
1. The QR code should be displayed prominently
2. Scan it with any UPI app (Google Pay, PhonePe, Paytm)
3. The UPI app should show:
   - Payee: LearnHub LMS
   - Amount: Exact course price (e.g., ₹1,499)
   - Note: Course name and order ID

### Step 4: Test Payment Flow
1. **Simulate Payment**: After scanning, manually send the exact amount in your UPI app
2. **Enter Transaction ID**: Copy the transaction ID from your UPI app
3. **Submit Form**: Enter the transaction ID and click "Verify Payment"
4. **Success**: You should be redirected to `student/success.php`

## 🔧 Configuration

### Update Your UPI Details

Edit `student/payment.php` lines 52-53:

```php
// Change these to your actual UPI details
$upi_id = "yourname@paytm"; // Your actual UPI ID
$upi_name = "Your Business Name"; // Your actual business name
```

**Common UPI ID Formats:**
- `yourname@paytm`
- `yourname@oksbi` (SBI)
- `yourname@oksbi` (HDFC)
- `mobilenumber@upi`
- `businessname@axis`

### QR Code Size

To change QR code size, edit line 58:

```php
// Change 300x300 to your desired size
$qr_code_url = "https://chart.googleapis.com/chart?chs=400x400&cht=qr&chl=" . urlencode($upi_url) . "&choe=UTF-8";
```

## 🎯 Features Already Implemented

✅ **Dynamic Price Generation**
- Automatically fetches course price from database
- Applies coupon discounts if provided
- Shows exact amount in QR code

✅ **Multiple Payment Methods**
- UPI QR Code (primary)
- Card Payment (Razorpay)
- UPI ID (manual)

✅ **Payment Verification**
- Manual transaction ID verification
- Records payment in database
- Creates enrollment record
- Redirects to success page

✅ **User Experience**
- Shows order summary
- Displays discount if coupon applied
- Shows exact amount to pay
- Provides transaction details

## 📊 Data Flow

```
1. User clicks "Pay & Enroll" on course page
   ↓
2. System fetches course price from database
   ↓
3. Applies any coupon discounts
   ↓
4. Generates UPI URL with exact amount
   ↓
5. Creates QR code from UPI URL
   ↓
6. Displays QR code on payment page
   ↓
7. User scans QR code with UPI app
   ↓
8. UPI app shows exact amount pre-filled
   ↓
9. User completes payment in UPI app
   ↓
10. User enters transaction ID on website
    ↓
11. System verifies and creates enrollment
    ↓
12. User redirected to success page
    ↓
13. Course appears in "My Learning"
```

## 🔍 Testing Different Scenarios

### Test 1: Different Course Prices
```
Course 1 (PHP): ₹1,499
Course 3 (HTML/CSS/JS): ₹999
Course 7 (Node.js): ₹1,599
Course 9 (ML): ₹2,499
```
Each should show its exact price in the QR code.

### Test 2: With Coupon
1. Go to payment page
2. Enter coupon code (e.g., "WELCOME50" for 50% off)
3. QR code should show discounted amount

### Test 3: Free Course
Free courses (price = ₹0) should skip payment and enroll directly.

## 🚨 Troubleshooting

### Issue 1: QR Code Not Showing
**Check**: Is your internet connection working? (Google Charts API requires internet)
**Solution**: Use local QR library like phpqrcode for offline generation

### Issue 2: Wrong Amount in QR
**Check**: Is database price correct?
**Solution**: Run `check_prices.php` to verify database values

### Issue 3: Payment Not Verifying
**Check**: Is transaction ID format correct?
**Solution**: Use actual UPI transaction ID format (e.g., "T123456789012345")

### Issue 4: QR Code Not Scanning
**Check**: Is QR code size appropriate?
**Solution**: Increase size in line 58 (e.g., 400x400)

## 📱 Mobile Testing

Test on actual mobile devices:
1. Open payment page on mobile
2. Use another phone's UPI app to scan QR
3. Verify amount is pre-filled correctly
4. Complete payment and verify

## 🎉 Success Indicators

Your UPI QR payment system is working correctly when:

✅ QR code displays on payment page
✅ Scanning shows exact course price
✅ Amount matches course price in database
✅ Payment verification works
✅ Enrollment is created after payment
✅ Course appears in "My Learning"

## 🔐 Security Notes

- Transaction IDs are stored in database
- Amounts are validated against database prices
- User must be logged in to access payment page
- Course must be approved and not already enrolled
- All data is sanitized and validated

## 📝 Next Steps (Optional Enhancements)

1. **Automated Verification**: Integrate with payment gateways for automatic verification
2. **Email Notifications**: Send payment confirmation emails
3. **Invoice Generation**: Create PDF invoices
4. **Payment History**: Show payment history in user profile
5. **Refund System**: Implement refund functionality
6. **Multiple UPI IDs**: Support multiple UPI IDs for redundancy

## 🆘 Support

If you encounter any issues:

1. Check `check_prices.php` for database prices
2. Check browser console for JavaScript errors
3. Check PHP error logs: `c:\xampp\apache\logs\error.log`
4. Verify UPI ID is correct and active
5. Test with different UPI apps

## 📚 Code References

- **Main Payment Page**: `student/payment.php` (lines 50-63)
- **Payment Processing**: `student/process_payment.php`
- **Coupon Logic**: `includes/functions.php` (lines 194-206)
- **Database Schema**: `database.sql` (courses table)

Your UPI QR code payment system is production-ready and fully functional! 🎉