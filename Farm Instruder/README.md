# 🛡️ Farm Intruder Alert System

An AI-ready IoT farm security system that uses an **ESP32-CAM** and an **Ultrasonic Sensor** to detect intruders, capture high-quality photos, and securely upload them to a centralized PHP/MySQL dashboard using encrypted API validation.

---

## 🌟 Features

- **Secured IoT Endpoint:** The upload api is locked with API key authentication to prevent unauthorized uploads.
- **Microsecond Collisions Prevention:** Filenames generated dynamically based on microsecond offsets.
- **Cyber-Security Console:** A dark glassmorphic telemetry dashboard built with vanilla CSS.
- **Acoustic Audio Alarm:** Synthesizer chime alerts generated natively using the HTML5 Web Audio API.
- **Desktop Push Notifications:** Optional permissions-based push alerts on new detections.
- **Operational Stats Panel:** Tracks total records, today's telemetry, network state, and real-time threat levels.
- **Interactive Archives Lookup:** Filter history by date with details and full-screen lightboxes.

---

## 📂 Repository Structure

```
├── .gitignore               # Configured to hide private keys/images
├── README.md                # Installation and configuration guide
├── schema.sql               # Database table initialization script
├── config.php.example       # Database & API configuration template
├── config.php               # [GITIGNORED] Active database credentials
├── index.php                # Operational dark-mode dashboard
├── upload.php               # Secured image upload API
├── count.php                # Client polling telemetry API
├── assets/
│   └── logo.png             # Console logo asset
├── uploads/                 # Storage for uploaded JPG frames (gitignored)
└── arduino/
    └── farm_intruder_cam/
        ├── farm_intruder_cam.ino  # ESP32-CAM board sketch
        ├── config.h.example       # Device credentials template
        └── config.h               # [GITIGNORED] Active WiFi & API credentials
```

---

## 🛠️ Setup Instructions

### 1. Database Setup
1. Create a MySQL database on your web server (e.g. Awardspace, cPanel, etc.).
2. Import the `schema.sql` file into your database using phpMyAdmin or a command line terminal:
   ```sql
   SOURCE schema.sql;
   ```
   This creates the `photos` table with indexing on the `created_at` column.

### 2. Backend Config
1. Duplicate `config.php.example` and rename the copy to `config.php`:
   ```bash
   cp config.php.example config.php
   ```
2. Open `config.php` and edit the database variables to match your hosting credentials:
   ```php
   define('DB_HOST', 'your_database_host');
   define('DB_USER', 'your_database_user');
   define('DB_PASS', 'your_database_password');
   define('DB_NAME', 'your_database_name');
   ```
3. Set a secure alphanumeric string for `API_KEY` (e.g., `FarmIntruderKey_82f1b8a9`). This key must match your device configuration.

### 3. Firmware configuration (ESP32-CAM)
1. Open your Arduino IDE.
2. Install the ESP32 board support packages (`Tools` > `Board` > `Boards Manager...` > search for `esp32`).
3. Make sure you have the following libraries installed:
   - `WiFi.h` (Built-in)
   - `HTTPClient.h` (Built-in)
4. Navigate to `arduino/farm_intruder_cam/` and rename `config.h.example` to `config.h`.
5. Open `config.h` and update your WiFi network credentials, your server upload URL, and the `apiKey`:
   ```cpp
   const char* ssid = "YOUR_WIFI_SSID_HERE";
   const char* password = "YOUR_WIFI_PASSWORD_HERE";
   const String serverUrl = "http://YOUR_SERVER_DOMAIN_HERE/upload.php";
   const String apiKey = "YOUR_SECRET_API_KEY_HERE"; // Must match config.php
   ```
6. Connect your ESP32-CAM board to your computer, set the board type to **AI Thinker ESP32-CAM**, select the correct port, and upload the sketch `farm_intruder_cam.ino`.

---

## 🔒 Security Design

```
+-----------+                   +--------------+                    +----------+
|           | -- HTTP POST ---> |  upload.php  | -- Validate Key -> |  MySQL   |
| ESP32-CAM |   [X-API-Key]     | (Checks Key) |                    | Database |
|           |                   +--------------+                    +----------+
+-----------+                          |
                                       x (Blocked if invalid/missing)
```

The ESP32-CAM sends the private API key inside the HTTP Request header `X-API-Key`. The backend script `upload.php` reads the header, validates it against the server-side `API_KEY`, and rejects the upload with a `401 Unauthorized` response code if keys do not match. This protects your storage space and database from spam.
