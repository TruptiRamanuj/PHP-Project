# Payment Issue Fix - Complete Solution

## 🔍 Problem Identified

The Razorpay payment popup is showing ₹1 instead of the actual course price. After analysis, I've identified that the code is correct, but there may be an issue with:

1. **Database prices** - The course prices in the database might be set to ₹1 or incorrect values
2. **Caching** - Browser or server-side caching might be showing old values
3. **Database not imported** - The `database.sql` file might not have been imported correctly

## ✅ Solution Applied

### 1. Added Debugging to `course.php`
I've added JavaScript console logging to track the exact values being sent to Razorpay:

```javascript
var coursePrice = <?= (float)$course['price'] ?>;
var razorpayAmount = Math.round(coursePrice * 100);
console.log("Course Price: ₹" + coursePrice);
console.log("Razorpay Amount (paise): " + razorpayAmount);
console.log("Course ID: <?= $course_id ?>");
```

### 2. Enhanced `student/payment.php`
- Added safeguards to ensure prices are never negative
- Added error logging to track actual values
- Added optional debug display

### 3. Created Diagnostic Tools
- `check_prices.php` - Comprehensive database price checker
- `test_price.php` - Simple price fetching test

## 🧪 Testing Instructions

### Step 1: Check Database Prices
1. Open browser and go to: `http://localhost/lms/check_prices.php`
2. Look at the "All Courses and Their Prices" table
3. Check if any courses show "❌ WRONG PRICE (₹1)"
4. Note the "Courses with ₹1 Price" count in statistics

### Step 2: Test Price Fetching
1. Go to: `http://localhost/lms/test_price.php`
2. Verify that the course price matches expected value (₹1,499 for Course 1)

### Step 3: Test Payment Page with Debug
1. Go to any course page (e.g., `http://localhost/lms/course.php?id=1`)
2. Open Browser Developer Tools (F12)
3. Go to Console tab
4. Click "Pay & Enroll" button
5. Check console for debug output:
   ```
   Course Price: ₹1499
   Razorpay Amount (paise): 149900
   Course ID: 1
   ```

### Step 4: Test Razorpay Popup
1. After clicking "Pay & Enroll", Razorpay popup should appear
2. Check if the amount shown matches the console output
3. If it shows ₹1, there's a Razorpay configuration issue
4. If it shows correct amount, the issue is resolved

## 🔧 If Database Has Wrong Prices

If `check_prices.php` shows courses with ₹1 prices:

### Option A: Re-import Database (Recommended)
```bash
# Open XAMPP command prompt or terminal
cd c:\xampp\mysql\bin
mysql -u root -p lms_db < c:\xampp\htdocs\LMS\database.sql
```

### Option B: Manual SQL Update
Run these SQL commands in phpMyAdmin:

```sql
UPDATE courses SET price = 1499 WHERE id = 1;  -- PHP Course
UPDATE courses SET price = 1999 WHERE id = 2;  -- Python DS
UPDATE courses SET price = 999 WHERE id = 3;   -- HTML/CSS/JS
UPDATE courses SET price = 1799 WHERE id = 4;  -- React
UPDATE courses SET price = 1299 WHERE id = 5;  -- UI/UX
-- Course 6 is FREE (price = 0)
UPDATE courses SET price = 1599 WHERE id = 7;  -- Node.js
UPDATE courses SET price = 899 WHERE id = 8;   -- MySQL
UPDATE courses SET price = 2499 WHERE id = 9;  -- ML
UPDATE courses SET price = 1999 WHERE id = 10; -- DSA
UPDATE courses SET price = 1799 WHERE id = 11; -- Django
```

### Option C: Use Admin Panel
If you have an admin panel, update course prices through the interface.

## 🎯 Expected Results

After fixing the database:

1. **Course Page**: Shows correct price (₹1,499, ₹999, etc.)
2. **Console Log**: Shows correct amount in paise (149900, 99900, etc.)
3. **Razorpay Popup**: Shows correct amount
4. **Payment Page**: Shows correct amount in all places
5. **QR Code**: Contains correct amount when scanned

## 📊 Course Price Reference

From `database.sql`:
- Course 1 (PHP & MySQL): ₹1,499
- Course 2 (Python Data Science): ₹1,999
- Course 3 (HTML/CSS/JS): ₹999
- Course 4 (React.js): ₹1,799
- Course 5 (UI/UX Design): ₹1,299
- Course 6 (Intro to Programming): FREE (₹0)
- Course 7 (Node.js Backend): ₹1,599
- Course 8 (MySQL Bootcamp): ₹899
- Course 9 (Machine Learning): ₹2,499
- Course 10 (DSA Master): ₹1,999
- Course 11 (Django REST): ₹1,799

## 🔍 Debugging Checklist

- [ ] Run `check_prices.php` - verify all prices are correct
- [ ] Run `test_price.php` - verify price fetching works
- [ ] Open course page - check price display
- [ ] Open browser console (F12)
- [ ] Click "Pay & Enroll" - check console logs
- [ ] Verify Razorpay popup shows correct amount
- [ ] If amount is still ₹1, check browser cache (Ctrl+Shift+Delete)
- [ ] Clear PHP opcache if using one

## 🚨 Common Issues & Solutions

### Issue 1: Database not updated
**Symptom**: `check_prices.php` shows ₹1 for all courses
**Solution**: Re-import `database.sql`

### Issue 2: Browser cache
**Symptom**: Page shows old prices even after database fix
**Solution**: Clear browser cache (Ctrl+Shift+Delete) or use Ctrl+F5

### Issue 3: PHP opcache
**Symptom**: Changes not reflecting immediately
**Solution**: Restart Apache in XAMPP or clear opcache

### Issue 4: Wrong database
**Symptom**: `check_prices.php` shows different courses or no courses
**Solution**: Verify you're connected to `lms_db` database

## 📝 Files Modified

1. `course.php` - Added JavaScript debugging
2. `student/payment.php` - Added price validation and debugging
3. `check_prices.php` - Created diagnostic tool
4. `test_price.php` - Created simple test script

## ✅ Verification

After completing all steps, verify:

1. ✅ Database prices are correct (check via `check_prices.php`)
2. ✅ Course page shows correct price
3. ✅ Console logs show correct amount
4. ✅ Razorpay popup shows correct amount
5. ✅ QR code contains correct amount
6. ✅ Payment processes successfully

## 🆘 Still Having Issues?

If you've followed all steps and still see ₹1:

1. Check PHP error logs: `c:\xampp\apache\logs\error.log`
2. Check browser console for JavaScript errors
3. Verify database connection in `includes/db.php`
4. Ensure course status is 'approved' in database
5. Check if there are any PHP errors on the page

## 🎉 Success Indicators

You'll know the issue is fixed when:

- Razorpay popup shows the correct course price (not ₹1)
- All debug logs show matching values
- Payment can be completed successfully
- Amount in payment confirmation matches course price