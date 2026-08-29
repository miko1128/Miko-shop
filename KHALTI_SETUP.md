# Khalti Payment Integration Setup Guide

This guide will help you set up Khalti payment gateway integration with your Miko e-commerce application.

## Prerequisites
- PHP 7.4 or higher with cURL extension enabled
- Active Khalti merchant account
- Test/Live API credentials from Khalti

## Step 1: Create a Khalti Account

1. Visit [Khalti.com](https://khalti.com)
2. Sign up for a merchant account
3. Verify your account through email
4. Complete your merchant profile

## Step 2: Get API Credentials

1. Log in to your Khalti dashboard
2. Navigate to **Settings** → **Developer Settings**
3. Copy your **Public Key** and **Secret Key**
4. Keep these credentials secure - never share them publicly

## Step 3: Add Credentials to config.php

Edit `config.php` and replace the Khalti credentials:

```php
// Khalti payment gateway credentials
const KHALTI_PUBLIC_KEY = 'your_actual_public_key_here';
const KHALTI_SECRET_KEY = 'your_actual_secret_key_here';
```

### For Testing:
- Use test keys provided by Khalti
- They start with `test_public_key_` and `test_secret_key_`

### For Production:
- Use live keys provided by Khalti
- They start with `live_public_key_` and `live_secret_key_`
- Ensure your domain is whitelisted in Khalti settings

## Step 4: Configure Return URL

1. In your Khalti dashboard, go to **Settings** → **URLs**
2. Set the **Return URL** to: `http://yourdomain.com/khalti_verify.php`
3. (Replace `yourdomain.com` with your actual domain)

## Step 5: Enable Khalti in Checkout

The Khalti option should already be available in the payment methods dropdown on the checkout page. Users can select "Khalti" as their payment method.

## Files Created/Modified

- **config.php** - Added Khalti credentials
- **db.php** - Added Khalti payment functions:
  - `initiateKhaltiPayment()` - Start payment process
  - `verifyKhaltiPayment()` - Verify payment completion
  - `getOrderByKhaltiPidx()` - Get order by payment ID
- **checkout.php** - Added Khalti payment handling
- **khalti_verify.php** - Handles Khalti callback (NEW)
- **order_success.php** - Updated to handle Khalti verification

## Testing Khalti Integration

### Test Cards (for test environment):
- Card Number: `4111111111111111`
- CVV: `100` (any 3 digits)
- Expiry: `12/25` (any future date)

### Test Flow:
1. Add products to cart
2. Go to checkout
3. Select "Khalti" as payment method
4. Fill in shipping details
5. Click "Place Order"
6. You'll be redirected to Khalti payment page
7. Use test card credentials above
8. Complete payment
9. You'll be redirected back to your store with order confirmation

## Troubleshooting

### Issue: "Unable to start Khalti checkout"
- **Solution**: Verify that KHALTI_SECRET_KEY is set correctly in config.php
- Check that you're not using placeholder values like `YOUR_SECRET_KEY`

### Issue: Payment verification fails
- **Solution**: Ensure your return URL is correctly configured in Khalti dashboard
- Verify that cURL is enabled in your PHP installation
- Check server logs for error messages

### Issue: Orders marked as "Payment Failed"
- **Solution**: The payment verification may have failed
- Check that the Khalti API credentials are correct
- Ensure your server can make outbound HTTPS requests

## API Endpoints Used

- **Initiate Payment**: `https://a.khalti.com/api/v2/epayment/initiate/`
- **Verify Payment**: `https://a.khalti.com/api/v2/epayment/complete/`

## Security Best Practices

1. **Never commit secrets to version control**
   - Use environment variables in production
   - Keep test and live keys separate

2. **HTTPS Only**
   - Always use HTTPS in production
   - Khalti requires secure URLs

3. **Validate on Backend**
   - Always verify payments on your server
   - Never trust client-side payment status

4. **Keep Dependencies Updated**
   - Regularly update your PHP version
   - Monitor for security advisories

## Additional Resources

- [Khalti Developer Documentation](https://docs.khalti.com/)
- [Khalti API Reference](https://docs.khalti.com/api-reference/)
- [Khalti Test Environment](https://test-admin.khalti.com/)

## Support

For issues with:
- **Khalti Integration**: Contact Khalti support at support@khalti.com
- **Your Application**: Review the error logs in your server

---

**Last Updated**: 2026-06-20
