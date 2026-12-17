# Woo New Order Alert

Popup, sound and desktop alerts for new WooCommerce orders — right inside your WordPress dashboard.

Built by [Habibullah](https://x.com/habibullah__dev) · [Website](https://habibullahio.framer.website/)

## Features

### In-dashboard notifications
- **Instant popups** for every new order, shown bottom-left of the admin screen.
- Popup card includes order number, customer name (with initials avatar), formatted total, order status, item count and a "time ago" label.
- Click **View order** to open the order edit screen in a new tab.
- Popups stack up to 6 at a time and auto-close after 10 seconds, or dismiss instantly with the close button.
- Uses a smooth slide-in/out animation and an animated progress bar.

### Sound alerts
- 6 built-in tones: **Chime, Bell, Ding, Pop, Alert, Pulse**.
- **Custom sound upload** from the WordPress media library (MP3 or WAV).
- **Volume control** from 0% to 100%.
- Preview any tone or the uploaded file directly from the settings page.
- A single click/keypress in the dashboard unlocks browser audio (handles autoplay policies).
- Playback failures are handled quietly and never break the popup.

### Desktop notifications
- Optional **system/browser notifications** for new orders.
- Dedicated **Allow in browser** button to request notification permission safely.
- **Send test** button to verify desktop notifications instantly.
- Works with both callback-style and Promise-style browser permission APIs.
- Requires HTTPS or localhost; shows a clear message when the context is insecure.
- Test and live notifications use unique tags so each one is visible.
- Requires the setting toggle to be on before a test can be sent.

### Order detection
- Polls for new orders every **5 seconds** using AJAX.
- Tracks the highest order ID and only alerts for genuinely new orders (no duplicates).
- Remembers the last order ID in browser storage and syncs it across open tabs.
- Works with both legacy post storage and **HPOS** (High-Performance Order Storage).
- Handles pending, processing, on-hold, completed, cancelled, refunded and failed orders.
- Handles guest and registered customers, with sensible fallback labels.

### Settings & security
- Clean settings page under **WooCommerce → Order Notifications**.
- Master on/off switch for all alerts.
- AJAX endpoints protected by **nonces** and `manage_woocommerce` capability checks.
- All output escaped and translated (text domain: `woo-new-order-alert`).
- Asset cache-busting by file modification time — updates never serve stale JS/CSS.
- Shows an admin notice when WooCommerce is not active.
- No external dependencies — uses plain JavaScript and the WordPress/WooCommerce APIs.

## Installation

1. Download the plugin zip.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Upload the zip and click **Install Now**, then **Activate**.
4. Go to **WooCommerce → Order Notifications** and configure your alerts.
5. Keep a dashboard tab open while you want to receive alerts.

## Requirements

- WordPress with WooCommerce active.
- A dashboard user with the `manage_woocommerce` capability.
- Desktop notifications require an HTTPS site (or localhost) and browser permission.

## Credit

Created by **Habibullah** — contact on X: [https://x.com/habibullah__dev](https://x.com/habibullah__dev)

## License

GPL-2.0-or-later
