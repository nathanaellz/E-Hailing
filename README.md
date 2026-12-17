# README — Crab E-Hailing System

**Crab E-Hailing System | Version 1.0**
Student project submission • Windows / localhost

This document explains how to install, configure and run the Crab E-Hailing System on another computer. Crab is a browser-based ride-hailing website, modelled on apps such as Grab, for Malaysia. Passengers book and pay for rides, drivers accept and complete trips, and administrators manage drivers, passengers, payments, vouchers, reviews and support.

---

## 1. Project information

| Item | Details |
|---|---|
| Project | Crab E-Hailing System v1.0 |
| Developers | Thien Jien Hien, Nathanael Lin Zi Qian, Isaac Lin Yuk Yong, Chua Kian Tet |
| GitHub repository | https://github.com/thienjh12345/E-Hailing |
| Live website | e-hailing-production.up.railway.app/ |

The system has three portals that share one sign-in page:

- **Passenger portal** (`passenger/`): register, book rides on a map, track the trip, pay by cash, card or CrabPay wallet, top up the wallet, use vouchers, rate drivers, chat with the driver and Crab Support.
- **Driver portal** (`driver/`): register with vehicle photos and documents, go online, accept and complete ride requests, view earnings, rate passengers, chat with passengers.
- **Admin console** (`admin/`): dashboard, rides, approve or suspend drivers, passengers, payments and refunds, commission and earnings, vouchers, reviews, support chat.

---

## 2. System requirements

| Software / component | Requirement |
|---|---|
| Operating system | Windows 10 or 11 |
| XAMPP | PHP 8.0 or later (tested with PHP 8.2.12), Apache, MariaDB 10.4 or later, phpMyAdmin |
| PHP extensions | `pdo_mysql`, `mbstring`, `fileinfo` and `openssl`. All are enabled in a default XAMPP install. |
| Web browser | Chrome, Edge or Firefox, with JavaScript enabled |
| Internet connection | Needed for the booking map (OpenStreetMap tiles and address search). Everything else works offline. |
| Disk space | About 100 MB free in addition to XAMPP |
| Code editor (optional) | Visual Studio Code |
| Git (optional) | Needed only when cloning the repository with Git |

Download XAMPP from https://www.apachefriends.org/.

No Composer, Node.js, npm, API keys or external services are needed. The map library (Leaflet) is already included in `assets/vendor/leaflet`. Card payments, wallet top-ups, SMS codes and the emergency call are **simulated** inside the system.

---

## 3. Project package

```
E-Hailing/
  index.php                 Landing page
  login.php                 One sign-in page for passengers, drivers and admins
  forgot-password.php       Password reset (passengers and drivers)
  admin/                    Admin console pages
  driver/                   Driver portal pages
  passenger/                Passenger portal pages
  includes/                 Shared PHP: database connection, helpers, logic for booking, payments, chat, etc.
  config/
    config.example.php      Database and site settings template
  assets/
    css/  js/  img/         Stylesheets, scripts and images
    vendor/leaflet/         Map library
    samples/drivers/        Sample driver photos and documents (marked "SAMPLE")
  database/
    schema.sql              Creates the crab_db database, all tables and the admin account
    seed.sql                Demo passengers, drivers, rides, payments and vouchers
    migrations/             Upgrade scripts for databases made with an older schema
    samples/                Script that generated the sample driver files
  uploads/                  Created automatically when users upload photos or documents
  README.md                 This installation guide
```

`schema.sql` and `seed.sql` contain only made-up demo data. No real personal data or production passwords are included.

---

## 4. Download and prepare the application

1. Download XAMPP from https://www.apachefriends.org/ and install it in the default location, `C:\xampp`.
2. In `C:\xampp\htdocs`, create a folder named `ehailing`.
3. Get the project files in one of these ways:
   - **Submitted ZIP:** extract it and copy the `E-Hailing` folder into `C:\xampp\htdocs\ehailing`.
   - **GitHub ZIP:** on the repository page click **Code > Download ZIP**, extract it, rename the folder from `E-Hailing-main` to `E-Hailing` and copy it into `C:\xampp\htdocs\ehailing`.
   - **Git:** open a terminal in `C:\xampp\htdocs\ehailing` and run:
     ```
     git clone https://github.com/thienjh12345/E-Hailing.git
     ```
4. Check that this file exists:
   ```
   C:\xampp\htdocs\ehailing\E-Hailing\index.php
   ```

> The folder path matters. The site expects to be at `/ehailing/E-Hailing`. If you put it somewhere else, change `BASE_URL` in step 6.

---

## 5. Start the server and import the database

1. Open **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**. Both should turn green.
2. In a browser, open http://localhost/phpmyadmin.
3. Do **not** select a database first. Click the **Import** tab at the top of the server page.
4. Click **Choose File**, select `database/schema.sql` from the project folder and click **Import** (or **Go**).
   This creates the `crab_db` database (utf8mb4_unicode_ci) with 16 tables: `admins`, `passengers`, `passenger_saved_places`, `drivers`, `driver_documents`, `driver_change_requests`, `vouchers`, `rides`, `payments`, `payment_cards`, `wallet_transactions`, `wallet_topups`, `chat_conversations`, `chat_messages`, `ride_emergencies` and `app_settings`. It also creates the admin account.
5. Click **Import** again and import `database/seed.sql` the same way. This adds the demo passengers, drivers, rides, payments, chats and vouchers used in section 8.
6. Click `crab_db` in the left panel and check that the tables appear and contain rows.

**Alternative (command line):** open a terminal in the project folder and run:

```
C:\xampp\mysql\bin\mysql -u root < database\schema.sql
C:\xampp\mysql\bin\mysql -u root < database\seed.sql
```

---

## 6. Configure the database

1. In the `config` folder, copy `config.example.php` and name the copy `config.php`.
2. Open `config/config.php` and check the settings. These are the defaults for a fresh XAMPP install:

```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'crab_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Path to the project from the web root, no trailing slash.
// e.g. http://localhost/ehailing/E-Hailing  ->  '/ehailing/E-Hailing'
define('BASE_URL', '/ehailing/E-Hailing');

define('APP_NAME', 'Crab');
define('APP_TIMEZONE', 'Asia/Kuala_Lumpur');
define('CURRENCY', 'RM');
```

3. Save the file.

- If your MySQL `root` account has a password, enter it in `DB_PASS`.
- If MySQL runs on a different port (for example 3307), set `DB_HOST` to `'localhost;port=3307'`.
- If the project is in a different folder, set `BASE_URL` to match. For example, `C:\xampp\htdocs\crab` becomes `'/crab'`.

`config.php` is listed in `.gitignore`, so local passwords are never committed to GitHub.

---

## 7. Run and log in

Keep Apache and MySQL running and open this address in your browser:

```
http://localhost/ehailing/E-Hailing/
```

Do not open `index.php` by double-clicking the file. The landing page should appear. Click **Log in** at the top to open the sign-in page. It is one form for everyone: enter an email and password and the system detects whether the account is a passenger, driver or admin and opens that dashboard.

**Demo accounts** (created by `schema.sql` and `seed.sql`; passwords are stored as bcrypt hashes):

| Role | Email | Password | Notes |
|---|---|---|---|
| Administrator | `admin@crab.com` | `admin123` | Full admin console |
| Passenger | `wei.jie.tan@mail.com` | `password` | No live trip, so can book a new ride (Klang Valley) |
| Passenger | `chloe.lim@mail.com` | `password` | Has a live trip and completed trips to rate |
| Driver | `ahmad.faizal@crabdriver.com` | `password` | Approved, Klang Valley, free to accept rides |
| Driver | `tan.boon.huat@crabdriver.com` | `password` | Kota Kinabalu; has a profile change waiting for admin review |

All other demo passengers and drivers in `seed.sql` also use the password `password`.

These are disposable local test accounts. Do not reuse them on a live website.

**Test card** for card payments and top-ups (simulated): `4242 4242 4242 4242`, any future expiry date, any 3-digit CVV.
**Demo voucher codes:** `WELCOME10`, `CRAB5`, `PREMIUM20`, `BIKE2`.

---

## 8. Demonstration procedure

Using two different browsers (for example Chrome and Edge), or one normal and one private window, lets you stay logged in as a passenger and a driver at the same time.

**Booking a ride (passenger and driver)**

1. **Driver:** log in as `ahmad.faizal@crabdriver.com`, open **Ride requests** and make sure the driver is **online**.
2. **Passenger:** log in as `wei.jie.tan@mail.com` and open **Book a ride**. Choose a pick-up and destination in Kuala Lumpur (for example Pavilion KL to KLCC), choose **Car**, enter voucher `WELCOME10` and choose **Card** as payment. Confirm that the discount appears in the price, then book. The page shows *Finding a driver*.
3. **Driver:** refresh **Ride requests**, accept the new request, then click **Start trip** and **Complete trip**. Check that the earnings shown are the fare minus the Crab fee.
4. **Passenger:** confirm that the trip page updates by itself, then open **My rides**, view the **receipt** and rate the driver.
5. **Chat:** open **Message driver** on the trip, send a message and confirm that it appears on the driver's **Messages** page within a few seconds.

**Wallet and support (passenger)**

6. Open **Wallet > Top up**, top up RM 20 using FPX, enter the 6-digit code shown in the on-screen SMS, and confirm that the balance increases.
7. Open **Messages > Crab Support**, write a message and check that the Crab Assistant replies.
8. Log out.

**Administration**

9. Log in as `admin@crab.com`. Check the dashboard statistics and the **Drivers by state** map.
10. Open **Drivers**, open `Tan Boon Huat`, and approve or reject the pending profile change.
11. Open **Rides** and find the trip you just made. Open **Payments**, **Earnings** (commission) and **Reviews** and confirm that the trip and rating appear.
12. Open **Vouchers**, create a new voucher (for example 10% off for 1 week) and confirm that it appears in the list.
13. Open **Support** and reply to the passenger's message.
14. Log out.

**Access control**

15. While logged out, open http://localhost/ehailing/E-Hailing/admin/ and confirm that you are sent to the sign-in page.
16. Log in as a passenger and try to open the admin URL above. Confirm that the admin pages cannot be accessed.

---

## 9. Troubleshooting

| Problem | Solution |
|---|---|
| Apache will not start | Another program (often Skype or IIS) is using port 80. Check the XAMPP log, or change Apache to port 8080 and use `http://localhost:8080/ehailing/E-Hailing/` and `http://localhost:8080/phpmyadmin`. |
| MySQL will not start | Another MySQL service is using port 3306. Stop it, or change XAMPP's port and update `DB_HOST` (see section 6). |
| 404 Not Found | Check that the folder is `C:\xampp\htdocs\ehailing\E-Hailing` and that `index.php` is directly inside it. |
| Page loads without styles, or links go to the wrong place | `BASE_URL` in `config/config.php` does not match the folder path. |
| "Missing config/config.php" | Copy `config/config.example.php` to `config/config.php` (section 6). |
| "Database connection failed" | Start MySQL, then check `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` in `config/config.php`. |
| "Table doesn't exist" or "Unknown column" | Import `schema.sql` again. If you are upgrading an older copy of the database, see section 10. |
| Login fails | Make sure `seed.sql` was imported after `schema.sql`. Passwords are case-sensitive. |
| The booking map is blank | The map needs an internet connection. Without one, the page falls back to a list of popular places. |
| "Use my current location" does not work | The browser only allows location on `localhost` or `https` addresses, and you must click Allow. |
| Driver sees no ride requests | The driver must be online and approved, and the pick-up must be in the driver's state. Klang Valley drivers get KL, Selangor and Putrajaya trips. |
| Photo or document upload fails | Files must be images or PDFs up to 5 MB. Check that Apache can create the `uploads/` folder in the project. |
| Blank page | Check `C:\xampp\php\logs\php_error_log` and `C:\xampp\apache\logs\error.log`. Turn on detailed errors only on a local computer. |

---

## 10. Stop, restart, reset and upgrade

- **Stop:** log out, close the browser and click **Stop** for Apache and MySQL in XAMPP Control Panel.
- **Restart:** start Apache and MySQL again and reopen http://localhost/ehailing/E-Hailing/.
- **Reset demo data:** first export a backup from phpMyAdmin (select `crab_db` > **Export**) if you want to keep anything. Then import `schema.sql` and `seed.sql` again. **This deletes all existing records** in `crab_db`, including new accounts and trips. Uploaded files in `uploads/` are not deleted.
- **Upgrade an older database without losing data:** run the files in `database/migrations/` that you have not run yet, in number order (`001_driver_profiles.sql` up to `016_emergency_end_and_ratings.sql`). They add new tables and columns but keep existing data.

---

## 11. Online access and security

This system is meant to run on localhost. To put it online you need a PHP and MySQL web host and a separate online database. GitHub Pages cannot run PHP.

Before going live:

- Change the admin password (`admin@crab.com` / `admin123`) and do not import `seed.sql`.
- Use HTTPS, a database user with its own strong password, and non-sensitive data.
- Do not upload `config/config.php`, SQL backups or the `uploads/` folder to GitHub.

Security measures already in the system:

- Passwords are stored as bcrypt hashes.
- All database queries use prepared statements (PDO).
- Output is escaped to prevent cross-site scripting.
- Every form has a CSRF token.
- Uploads are checked by file type and size, and scripts cannot run from the `uploads/` folder.
- Only a card's brand, last 4 digits and expiry are stored, never the full number or CVV.

**Simulated features:** card payments, FPX and e-wallet top-ups, SMS codes and the emergency (911) call do not contact any real bank, SMS service or emergency service. Malaysia's real emergency number is 999.

### Deploying on Railway

The `Dockerfile` runs Crab with PHP 8.3 + Apache on [Railway](https://railway.com) (or any Docker host). Vercel can't run PHP.

1. In a Railway project, add a **MySQL** database, then **Deploy from GitHub repo** → this repo.
2. On the app service, add the variable `MYSQL_URL` = `${{MySQL.MYSQL_URL}}`, then **Settings → Networking → Generate Domain**.
3. On first start the container creates the tables from `database/schema.sql` and loads `database/seed.sql` (set `SKIP_SEED=1` to skip the demo data). On later starts it runs any new files in `database/migrations/` that the database hasn't had yet.

Every push to the deployed branch redeploys automatically. `docker/railway-config.php` reads the database from the environment, so no `config.php` is needed. Uploaded photos live in `uploads/`, which is reset on each deploy unless you attach a Railway volume at `/var/www/html/uploads`.

---

## 12. Submission and support

**Submitted files:** the complete `E-Hailing` project folder (or ZIP), `database/schema.sql`, `database/seed.sql`, `config/config.example.php` and this `README.md`. The repository is at https://github.com/thienjh12345/E-Hailing. If it is private, the lecturer must be given access.

**Support contact:** [team contact email]

**Known limitations:**

- Payments, SMS and emergency calls are simulated.
- The trip road is an animation, not live GPS tracking.
- The Crab Assistant is rule-based, not AI.
- There are no email notifications.
- The map needs an internet connection.

**Installation test record:**

| Item | Result |
|---|---|
| Test date | [dd/mm/yyyy] |
| Computer / operating system | [e.g. Windows 11, a different computer from the development machine] |
| XAMPP / PHP / MariaDB version | [e.g. XAMPP 8.2.12 / PHP 8.2.12 / MariaDB 10.4.32] |
| Result | [e.g. Installed using only the submitted files; all steps in section 8 passed] |

---

## Appendix A — Feature guide

This section describes each feature and where its code is. It is meant for developers and markers.

### States (Crab anywhere in Malaysia)

- All 13 states and 3 federal territories are in `includes/states.php`. Passengers and drivers choose their **state** when they register (`passengers.state`, `drivers.state`) and can change it in their profile; admins see it in the Drivers / Passengers lists (with a state filter) and on each profile.
- **Drivers get ride requests that start in their state** — there's no "I'm driving in" picker any more. Kuala Lumpur, Selangor and Putrajaya drivers share the whole **Klang Valley** (`STATE_AREAS`), as in real life.
- The state of a map point is worked out from a list of about 390 reference towns (`STATE_TOWNS`): the point belongs to the state of the nearest town. Towns just across the border (Singapore, southern Thailand, Brunei, Indonesia) are on the list too, so points there count as outside Malaysia. The booking map (`assets/js/map-picker.js`) uses the same list, so the browser and the server always agree; each ride stores the state of its pick-up (`rides.state`).
- Trips can cross state borders but not the sea (Peninsular ↔ Borneo, Labuan, Langkawi, Tioman, Redang, Perhentian) and are at most **400 km** (`MAX_TRIP_KM`).
- Existing databases: run `database/migrations/012_states.sql` once — it fills in every passenger's and driver's state from where their trips start and replaces the old two-city columns.
- **Demo drivers in more states:** one approved driver each in Penang, Johor, Perak, Melaka, Sarawak, Pahang, Kedah and Terengganu (e.g. `teoh.wei.ming@crabdriver.com` in George Town, `jonathan.jugah@crabdriver.com` in Kuching; password `password`), with sample documents. Existing databases: run `database/migrations/013_more_demo_drivers.sql` once.
- **Drivers by state map** (admin dashboard, `includes/state_map.php` + `assets/js/state-map.js`): Malaysia shaded by how many drivers each state has — switch between Approved, Online now and All drivers; hover or focus a state for details, click it to open the Drivers list for that state; the ranking beside it lists the same numbers. The shading is one red scale (1 / 2 / 3–4 / 5+, grey = none) with its own dark-mode steps. State outlines (`includes/malaysia_map.php`) are © OpenStreetMap contributors (ODbL) via geoBoundaries, simplified; East Malaysia is drawn closer to the peninsula to save space.

### Forgot Password

- **Forgot password?** on the sign-in pages opens `forgot-password.php` (passengers and drivers). Enter the email **and** mobile number on the account; a 6-digit code is "texted" — for this school project the SMS appears on screen as a phone notification (no SMS service needed). Enter the code, then choose a new password (same rules as registration); you're sent back to sign in with a confirmation.
- The code works for 10 minutes, allows 5 wrong tries and can be re-sent after 30 seconds; only a hash of it is kept (in the session). A browser can ask for 5 codes per 15 minutes. If the details don't match, the page looks the same but no code arrives, so it can't be used to find registered emails. If a driver and a passenger account share the email and phone, you choose which one to reset. Admin accounts have no phone number, so admins ask the system administrator.

### Emergency ends the trip

- Pressing the **Emergency** (SOS) button during a trip — passenger or driver — calls the (simulated) 911 **and ends the trip straight away**: it's tagged **Emergency** everywhere trips are listed, the payment is cancelled so **the passenger isn't charged**, the driver earns nothing for it and it doesn't count as a cancellation. The ended trip and the "help on the way / arrived" tracker stay on both people's trip pages for 30 minutes. Admins can filter **Rides → Emergency**.

### Ratings & Reviews (both ways)

- **Passengers rate drivers** after a trip (My rides), now with an optional written review.
- **Drivers rate passengers** — Ride requests shows *Rate your passengers* for trips completed in the last 7 days (stars + optional review). A passenger's average (`passengers.rating`) is shown to drivers on ride requests and the current trip, and to admins on the passenger's page.
- **Admin → Reviews** (`admin/reviews.php`): every rating and review, both directions, with averages, low-rating count, filters (of drivers / of passengers, stars, written reviews only) and search. The trip page shows both reviews for that trip.
- Existing databases: run `database/migrations/016_emergency_end_and_ratings.sql` once.

### Crab Commission (how Crab earns)

- Crab keeps a **commission** — a percentage of every completed trip's fare (default **10%**); the driver earns the rest. Admins change the rate on **Earnings** (`admin/earnings.php`); a new rate applies to trips completed from then on, because each ride saves the rate and amount it was charged (`rides.commission_rate`, `rides.commission`).
- **Admin → Earnings:** commission earned, promo discounts Crab paid, Crab's net (commission − discounts) and trip fares for 7 days / 30 days / 12 months, a commission chart, and commission per driver. The trip page shows each trip's commission too.
- **Drivers** see fares − Crab fee = earnings on their Earnings page (with the fee per trip), "you earn RM …" on open ride requests, and their earnings when they complete a trip. Card and wallet trips are paid out after the fee; on cash trips the fee is owed to Crab.
- Logic in `includes/commission.php`. Existing databases: run `database/migrations/015_commission.sql` once (past trips get 10%).

### Ride Booking & Payments

- **Passengers** book from *Book a ride* (`passenger/book.php`): pick-up and destination anywhere in Malaysia (popular places per state in `includes/locations.php`), a note for the driver, Car / Premium / Bike with live prices, and how to pay. The same page then tracks the trip (finding a driver → driver on the way → on trip) and updates itself; they can cancel free of charge until pick-up. Requests nobody accepts within 10 minutes are cancelled automatically.
- **Map picker** (`assets/js/map-picker.js`): passengers drag the map under a fixed centre pin (it lifts while the map moves) or press *Search*; points must be in Malaysia, and the trip can't cross the sea or be longer than 400 km (see *States* below). Uses Leaflet (bundled in `assets/vendor/leaflet`) with OpenStreetMap tiles and Nominatim search, so the map needs internet — if it can't load, the page falls back to the list of popular places.
- **Quick picks** on the booking map: *Use my current location* sets the pick-up from the browser's location (the browser asks for permission; it only works on `localhost` or an `https` address) and fills in the street address — if the location is rough, the pin stays on the pick-up so it can be dragged to the exact spot. The passenger's **saved places** (Home, Work …) appear as buttons that set the destination in one tap. Saved places store map coordinates (`lat`/`lng`, filled in for the demo places); a place saved with only an address is looked up on the map instead, and editing a place's address clears its old coordinates. Existing databases: run `database/migrations/007_saved_place_coordinates.sql` once.
- **Trip road** (`includes/trip_road.php`, `assets/js/trip-road.js`): once a driver accepts, passenger and driver both see a real-looking street from above (asphalt, lane markings, kerbs, trees, street lamps that light up in dark mode) used as a loading bar: the driver's car — in its real colour, or a motorbike for bike rides — drives along the left lane from the driver to the *pick-up* bay, then to the *drop-off* bay, and a red route line fills in behind it. It is an illustration, not live GPS: each run takes 5 seconds and keeps looping (0–99%) while that part of the trip is in progress; it only shows **100%** when the driver presses *Start trip* or *Complete trip* (the passenger's road shows 100% too before their page updates). During an emergency the car stops where it is.
- **Emergency button** (`includes/emergency.php`, `assets/js/emergency.js`, `passenger/emergency.php`, `driver/emergency.php`): on a live trip both the passenger and the driver have a red *Emergency* button. It counts down 3 seconds (so it can be cancelled), then plays a **pretend call to 911** — ringing, then an operator who says help is on the way (spoken aloud by the browser when sound is on, and written out). A banner, a countdown and an ambulance on the trip road show whether help is **on the way** or **has arrived** (fake arrival 30–60 s later). The other person on the trip is alerted within a few seconds and can call too — both calls share the same help. Help goes to the pick-up point before the trip starts and to the destination once it has started. Saved in `ride_emergencies`. **This is a simulation — nothing contacts real emergency services** (Malaysia's real number is 999).
- **Drivers** use *Ride requests* (`driver/trips.php`): go online (they get requests that start in their state — see *States*), accept a request (only one driver can win it), start the trip, then complete it — or hand it back before pick-up so another driver gets it.
- **Payments** (`includes/payments.php`): *cash* (driver collects), *card* (charged when the trip ends) or *CrabPay wallet* (deducted when the trip ends; if the balance is too low by then it falls back to cash). Every trip has one row in `payments` with a receipt number; passengers see a receipt (`passenger/receipt.php`). The *Wallet* page (`passenger/wallet.php`) has top-ups (FPX or saved card), saved cards and the full history.
- **Admins**: *Payments* (`admin/payments.php`) shows totals by method and every payment; refunds (to the passenger's wallet) are on each trip's page.
- Card payments and top-ups are **simulated** — there is no real payment gateway. Only a card's brand, last 4 digits and expiry are stored, never the full number or CVV. Test card: `4242 4242 4242 4242`, any future expiry, any 3 digits.
- **Wallet top-ups** (`passenger/wallet.php` → `passenger/topup.php`, `includes/topups.php`, `assets/js/topup.js`): choose an amount and pay with **online banking (FPX)** — pick your bank and enter your account number — an **e-wallet** (Touch 'n Go eWallet, Boost, ShopeePay or MAE, with its registered mobile number) or a saved card. *Proceed to payment* opens a separate secure payment page that shows the amount, merchant, reference number and a 10-minute session timer; a (simulated) SMS arrives with a 6-digit TAC / verification code / OTP, and the money is only added once it is entered. 3 wrong codes decline the payment, the session expires after 10 minutes, and the passenger can resend the code (every 30 s) or cancel. Only the last 4 digits of a bank account / a masked phone number are stored (`wallet_topups`). Existing databases: run `database/migrations/008_wallet_topups.sql` once.
- **Promotional vouchers** (`admin/vouchers.php`, `admin/voucher_edit.php`, `includes/vouchers.php`): admins create vouchers with a code, a title, a **type** — *percentage off* (optionally capped, e.g. 20% up to RM 10) or *fixed RM off* — and the **period it is available** (start and end date/time, with quick 1 day / 3 days / 1 week / 2 weeks / 1 month / 3 months buttons). Optional rules: minimum fare, one ride type only, total uses and uses per passenger; a voucher can be listed under *Offers for you* or kept as a hidden code, and can be paused, ended early or (if never used) deleted. Passengers tap an offer or type a code on *Book a ride*; the discount shows in the prices and summary, and the server checks it again when booking (locking the voucher so a limited one can't be over-used). Crab pays the discount: `rides.fare` stays the full fare the driver earns, the passenger pays `fare − discount` (`rides.discount`, `payments.amount`), and cancelling a trip gives the voucher use back. Demo codes: `WELCOME10`, `CRAB5`, `PREMIUM20`, `BIKE2` (and `YEAREND15` scheduled, `MERDEKA69` ended). Existing databases: run `database/migrations/009_vouchers.sql` once.
- Existing databases: run `database/migrations/004_booking_payments.sql` once (it also creates payment records, cards and wallet histories for the trips already there), and `006_ride_emergencies.sql` for the emergency button.

### In-App Chat

- **Passenger ↔ driver:** every trip with a driver has its own chat (`passenger/messages.php`, `driver/messages.php`). Open it from *Message driver* on a trip, the live-trip card, or the driver's recent trips. Both sides can reply any number of times, during or after the trip.
- **Passenger ↔ Crab Support:** each passenger has one ongoing support chat (*Messages → Crab Support*, or *Get help* on a trip, which pre-fills the trip details). Any admin answers from **Support** (`admin/support.php`) and can mark it *Resolved*; it reopens automatically when the passenger writes again.
- New messages appear within ~3 seconds without refreshing (polling), with unread badges in every sidebar and *Seen* receipts. Without JavaScript the form still sends with a normal page reload.
- Admins can read a trip's passenger–driver chat on the ride page (for disputes). Messages are stored in `chat_conversations` / `chat_messages`; logic lives in `includes/chat.php`, browser code in `assets/js/chat.js`.
- **Crab Assistant** (`includes/chat_bot.php`): when a passenger writes to Crab Support, an automatic assistant replies straight away — "Hi Priya! What can I help you with?" with three buttons picked from their own account (a live trip, a failed payment or wallet top-up, their last trip, a cancelled trip, a suspension … then general topics). Tapping one (or typing words like *refund*, *lost*, *cancelled*, *promo*) gets an answer built from their data — the trip, driver and car, the fare breakdown, the top-up status — followed by *Did that help?*: **That helped, thanks!** closes the chat (resolved), **Talk to an agent** hands it to the support team. It replies to every message: anything it doesn't understand gets the options again plus *Talk to an agent*, and after a hand-off it confirms each new message. It only stays quiet while an agent is actively chatting (an admin replied in the last 30 minutes). A new greeting starts when its last message is 30+ minutes old or the chat was resolved. It is rule-based (no AI service or API key).
- **Reply, edit and delete** (every chat — passengers, drivers and admins): the ⋯ button on a message offers *Reply* (the reply shows a quote you can tap to jump to the original), *Edit* (your own messages, within 15 minutes; marked *edited*) and *Delete* (your own messages; shown as *This message was deleted* to everyone). Changes appear live for the other side. Deleted messages keep their row so replies still make sense.
- Existing databases: run `database/migrations/003_in_app_chat.sql` and `014_chat_assistant_and_message_actions.sql` once.

### Passenger Profile Management

- **Passengers** register at `passenger/register.php`, then manage their profile (details, emergency contact, preferred payment, photo), **saved places** (Home, Work, favourites — up to 6) and password, and see their full ride history.
- **Link to drivers:** every trip shows the driver's photo, vehicle and plate (from the driver profile). Rating a completed trip recalculates that driver's overall rating, which the driver and admin see immediately. Drivers see each passenger's name and photo on their recent trips.
- **Link to admin:** `admin/passenger.php` shows the full profile, stats, saved places and trips (linked to each driver's profile); admins can suspend with a reason the passenger sees, reactivate, or edit via *Edit profile*.
- Shared rules live in `includes/passenger_profile.php`; generic validators (phone, names, passwords) in `includes/validation.php`.

### Driver Profile Management

- **Drivers** register at `driver/register.php` (status *pending*), then manage their profile: contact details and photo save instantly; identity, licence and vehicle changes from an approved driver become a **change request**.
- **Date of birth & gender** are part of a driver's identity (sign-up, *Settings → Identity*, admin view/edit). They are filled in automatically from the MyKad number — its first 6 digits are the birth date (YYMMDD) and its last digit is odd for male, even for female — and must match it. Drivers must be at least `MIN_DRIVER_AGE` (21, as Malaysia's e-hailing / PSV rules require — `includes/driver_profile.php`). Like name and IC, an approved driver's changes need admin approval. Existing databases: run `database/migrations/010_driver_birth_date_gender.sql` once (it fills both in from each driver's IC).
- **Documents**: at sign-up drivers must upload 4 car photos (front, back, left, right) and 3 documents — the PUSPAKOM inspection certificate, a medical check-up report and their PSV (Public Service Vehicle) licence (photo or PDF, up to 5 MB each). They can replace any of them later from *Licence & vehicle*; admins see them all on the driver's page, and the driver home page reminds drivers of anything missing. The demo drivers come with **SAMPLE** photos and documents in `assets/samples/drivers/` — illustrations and paperwork made up for this project and watermarked “SAMPLE” (generated by `database/samples/make-sample-files.ps1` from `database/samples/sample-files.html`). Existing databases: run `database/migrations/011_driver_medical_psv_documents.sql` once.
- **Admins** see new applications and change requests in the sidebar badge, dashboard banners and the *Profile updates* tab, then approve/reject them on `admin/driver.php` (with a note the driver sees). Admins can also edit any driver directly via *Edit profile*.
- Shared rules (validation, normalising phone/IC/plate, change-request logic) live in `includes/driver_profile.php`, so both sides behave the same. Photos go to `uploads/drivers/` (git-ignored, scripts blocked).

### Project layout

| Folder | Purpose |
|---|---|
| `admin/` | Admin console — dashboard, rides, drivers (approve/suspend, profile review & edit), passengers (profile, suspend, edit) |
| `driver/` | Driver portal — register, login, home (go online), profile, licence & vehicle, password |
| `passenger/` | Passenger portal — register, login, home, ride history & ratings, profile, saved places, password |
| `includes/` | Shared PHP: DB connection (`db.php`), helpers, admin auth & layout, SVG charts |
| `assets/css`, `assets/js` | Styles (`admin.css` — brand colours are the tokens at the top) and scripts |
| `database/` | `schema.sql` (tables + default admin), `seed.sql` (demo data), `migrations/` (upgrades for existing databases) |
| `config/` | `config.example.php` template |
| `auth/`, `tracking/` | Reserved for shared auth and live tracking |

Shared conventions: use `db()` for a PDO connection, always use prepared statements, escape output with `e()`, and add `csrf_field()` / `verify_csrf()` to every POST form.
