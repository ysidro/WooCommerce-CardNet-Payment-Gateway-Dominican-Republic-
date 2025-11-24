# WooCommerce CardNet Payment Gateway (Dominican Republic)

This plugin adds a custom WooCommerce payment gateway that integrates with **CardNet** (Dominican Republic) to accept credit card payments using tokenization via CardNet’s PWCheckout.js.

Originally built for a real-world project, this plugin is published as a **code sample** showcasing a complete WordPress/WooCommerce payment integration with a third-party payment processor.

---

## 🚀 Features

- Adds a **“CardNet / Carnet”** payment method inside WooCommerce checkout.
- Supports:
  - **Test Mode** (sandbox)
  - **Live Mode** (production)
- Separate API credentials for each mode:
  - Test Publishable Key
  - Test Private Key
  - Live Publishable Key
  - Live Private Key
- Uses **PWCheckout.js** to securely tokenize card details via CardNet.
- Completes the transaction server-side using CardNet's **tokens/v1 Purchase API**.
- Handles full WooCommerce order workflow:
  - Marks order as paid
  - Reduces stock
  - Empties cart
  - Redirects to “Order Received” page
- Displays gateway form fields and injects token automatically at checkout.

---

## 💳 Payment Flow Overview

1. Customer chooses **CardNet** as the checkout payment method.
2. PWCheckout.js displays the CardNet payment widget.
3. Customer enters card details → CardNet returns a **PWToken**.
4. The token is submitted with the WooCommerce checkout form.
5. On the server:
   - The plugin calls CardNet’s `/Purchase` endpoint.
   - If **Approved**, order is completed.
   - If **Rejected**, an error notice is displayed.

Card data never touches the WordPress server — only the tok
