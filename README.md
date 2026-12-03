# E-Hailing
An e-hailing website that supposed to resembles like the application 'Grab'.

## Getting started (XAMPP)

1. Clone into `C:\xampp\htdocs\ehailing\E-Hailing` and start **Apache** and **MySQL** in XAMPP.
2. Create the database — in phpMyAdmin import `database/schema.sql`, then `database/seed.sql` (optional demo data). Or from a terminal:
   ```
   C:\xampp\mysql\bin\mysql -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql -u root < database\seed.sql
   ```
3. Copy `config/config.example.php` to `config/config.php` and adjust the DB settings / `BASE_URL` if needed. (`config.php` is git-ignored.)
4. Open **http://localhost/ehailing/E-Hailing/** — the homepage has one sign-in form for everyone: enter your email and password and Crab works out whether you are a passenger, driver or admin and takes you to that dashboard. If the same email and password belong to two accounts (e.g. a driver who is also a passenger), you choose which one to open. Logging out (or opening a portal page while signed out) brings you back here. The per-portal pages (`admin/login.php`, `driver/login.php`, `passenger/login.php`) still work too.

**Already imported an older schema?** Run the files in `database/migrations/` that you haven't run yet, in order (`001_…`, `002_…`, `003_in_app_chat.sql`, `004_booking_payments.sql`, `005_driver_documents.sql`, `006_ride_emergencies.sql`, `007_saved_place_coordinates.sql`, `008_wallet_topups.sql`, `009_vouchers.sql`, `010_driver_birth_date_gender.sql`, then `011_driver_medical_psv_documents.sql`) — they add the new columns/tables without touching your existing data. To get the latest demo data (e.g. the Kota Kinabalu rides and drivers), simply re-import `schema.sql` and then `seed.sql` (this resets the database to the demo data).

**Default admin login:** `admin@crab.com` / `admin123` — change it before going live.
The demo data covers two cities — the **Klang Valley** and **Kota Kinabalu, Sabah**. Each driver works in one city and every trip stays inside its driver's city. Demo drivers and passengers all use the password `password` — e.g. driver `tan.boon.huat@crabdriver.com` (has a pending profile change for the admin to review) and passenger `chloe.lim@mail.com` (has a live trip and trips to rate).

## Ride Booking & Payments

- **Passengers** book from *Book a ride* (`passenger/book.php`): pick-up and destination (same city — Klang Valley or Kota Kinabalu, list in `includes/locations.php`), a note for the driver, Car / Premium / Bike with live prices, and how to pay. The same page then tracks the trip (finding a driver → driver on the way → on trip) and updates itself; they can cancel free of charge until pick-up. Requests nobody accepts within 10 minutes are cancelled automatically.
- **Map picker** (`assets/js/map-picker.js`): passengers drag the map under a fixed centre pin (it lifts while the map moves) or press *Search*; points must be inside a service area (`SERVICE_AREAS` in `includes/locations.php`). Uses Leaflet (bundled in `assets/vendor/leaflet`) with OpenStreetMap tiles and Nominatim search, so the map needs internet — if it can't load, the page falls back to the list of popular places.
- **Quick picks** on the booking map: *Use my current location* sets the pick-up from the browser's location (the browser asks for permission; it only works on `localhost` or an `https` address) and fills in the street address — if the location is rough, the pin stays on the pick-up so it can be dragged to the exact spot. The passenger's **saved places** (Home, Work …) appear as buttons that set the destination in one tap. Saved places store map coordinates (`lat`/`lng`, filled in for the demo places); a place saved with only an address is looked up on the map instead, and editing a place's address clears its old coordinates. Existing databases: run `database/migrations/007_saved_place_coordinates.sql` once.
- **Trip road** (`includes/trip_road.php`, `assets/js/trip-road.js`): once a driver accepts, passenger and driver both see a real-looking street from above (asphalt, lane markings, kerbs, trees, street lamps that light up in dark mode) used as a loading bar: the driver's car — in its real colour, or a motorbike for bike rides — drives along the left lane from the driver to the *pick-up* bay, then to the *drop-off* bay, and a red route line fills in behind it. It is an illustration, not live GPS: each run takes 5 seconds and keeps looping (0–99%) while that part of the trip is in progress; it only shows **100%** when the driver presses *Start trip* or *Complete trip* (the passenger's road shows 100% too before their page updates). During an emergency the car stops where it is.
- **Emergency button** (`includes/emergency.php`, `assets/js/emergency.js`, `passenger/emergency.php`, `driver/emergency.php`): on a live trip both the passenger and the driver have a red *Emergency* button. It counts down 3 seconds (so it can be cancelled), then plays a **pretend call to 911** — ringing, then an operator who says help is on the way (spoken aloud by the browser when sound is on, and written out). A banner, a countdown and an ambulance on the trip road show whether help is **on the way** or **has arrived** (fake arrival 30–60 s later). The other person on the trip is alerted within a few seconds and can call too — both calls share the same help. Help goes to the pick-up point before the trip starts and to the destination once it has started. Saved in `ride_emergencies`. **This is a simulation — nothing contacts real emergency services** (Malaysia's real number is 999).
- **Drivers** use *Ride requests* (`driver/trips.php`): choose the city they drive in, go online, accept a request (only one driver can win it), start the trip, then complete it — or hand it back before pick-up so another driver gets it.
- **Payments** (`includes/payments.php`): *cash* (driver collects), *card* (charged when the trip ends) or *CrabPay wallet* (deducted when the trip ends; if the balance is too low by then it falls back to cash). Every trip has one row in `payments` with a receipt number; passengers see a receipt (`passenger/receipt.php`). The *Wallet* page (`passenger/wallet.php`) has top-ups (FPX or saved card), saved cards and the full history.
- **Admins**: *Payments* (`admin/payments.php`) shows totals by method and every payment; refunds (to the passenger's wallet) are on each trip's page.
- Card payments and top-ups are **simulated** — there is no real payment gateway. Only a card's brand, last 4 digits and expiry are stored, never the full number or CVV. Test card: `4242 4242 4242 4242`, any future expiry, any 3 digits.
- **Wallet top-ups** (`passenger/wallet.php` → `passenger/topup.php`, `includes/topups.php`, `assets/js/topup.js`): choose an amount and pay with **online banking (FPX)** — pick your bank and enter your account number — an **e-wallet** (Touch 'n Go eWallet, Boost, ShopeePay or MAE, with its registered mobile number) or a saved card. *Proceed to payment* opens a separate secure payment page that shows the amount, merchant, reference number and a 10-minute session timer; a (simulated) SMS arrives with a 6-digit TAC / verification code / OTP, and the money is only added once it is entered. 3 wrong codes decline the payment, the session expires after 10 minutes, and the passenger can resend the code (every 30 s) or cancel. Only the last 4 digits of a bank account / a masked phone number are stored (`wallet_topups`). Existing databases: run `database/migrations/008_wallet_topups.sql` once.
- **Promotional vouchers** (`admin/vouchers.php`, `admin/voucher_edit.php`, `includes/vouchers.php`): admins create vouchers with a code, a title, a **type** — *percentage off* (optionally capped, e.g. 20% up to RM 10) or *fixed RM off* — and the **period it is available** (start and end date/time, with quick 1 day / 3 days / 1 week / 2 weeks / 1 month / 3 months buttons). Optional rules: minimum fare, one ride type only, total uses and uses per passenger; a voucher can be listed under *Offers for you* or kept as a hidden code, and can be paused, ended early or (if never used) deleted. Passengers tap an offer or type a code on *Book a ride*; the discount shows in the prices and summary, and the server checks it again when booking (locking the voucher so a limited one can't be over-used). Crab pays the discount: `rides.fare` stays the full fare the driver earns, the passenger pays `fare − discount` (`rides.discount`, `payments.amount`), and cancelling a trip gives the voucher use back. Demo codes: `WELCOME10`, `CRAB5`, `PREMIUM20`, `BIKE2` (and `YEAREND15` scheduled, `MERDEKA69` ended). Existing databases: run `database/migrations/009_vouchers.sql` once.
- Existing databases: run `database/migrations/004_booking_payments.sql` once (it also creates payment records, cards and wallet histories for the trips already there), and `006_ride_emergencies.sql` for the emergency button.

## In-App Chat

- **Passenger ↔ driver:** every trip with a driver has its own chat (`passenger/messages.php`, `driver/messages.php`). Open it from *Message driver* on a trip, the live-trip card, or the driver's recent trips. Both sides can reply any number of times, during or after the trip.
- **Passenger ↔ Crab Support:** each passenger has one ongoing support chat (*Messages → Crab Support*, or *Get help* on a trip, which pre-fills the trip details). Any admin answers from **Support** (`admin/support.php`) and can mark it *Resolved*; it reopens automatically when the passenger writes again.
- New messages appear within ~3 seconds without refreshing (polling), with unread badges in every sidebar and *Seen* receipts. Without JavaScript the form still sends with a normal page reload.
- Admins can read a trip's passenger–driver chat on the ride page (for disputes). Messages are stored in `chat_conversations` / `chat_messages`; logic lives in `includes/chat.php`, browser code in `assets/js/chat.js`.
- Existing databases: run `database/migrations/003_in_app_chat.sql` once.

## Passenger Profile Management

- **Passengers** register at `passenger/register.php`, then manage their profile (details, emergency contact, preferred payment, photo), **saved places** (Home, Work, favourites — up to 6) and password, and see their full ride history.
- **Link to drivers:** every trip shows the driver's photo, vehicle and plate (from the driver profile). Rating a completed trip recalculates that driver's overall rating, which the driver and admin see immediately. Drivers see each passenger's name and photo on their recent trips.
- **Link to admin:** `admin/passenger.php` shows the full profile, stats, saved places and trips (linked to each driver's profile); admins can suspend with a reason the passenger sees, reactivate, or edit via *Edit profile*.
- Shared rules live in `includes/passenger_profile.php`; generic validators (phone, names, passwords) in `includes/validation.php`.

## Driver Profile Management

- **Drivers** register at `driver/register.php` (status *pending*), then manage their profile: contact details and photo save instantly; identity, licence and vehicle changes from an approved driver become a **change request**.
- **Date of birth & gender** are part of a driver's identity (sign-up, *Settings → Identity*, admin view/edit). They are filled in automatically from the MyKad number — its first 6 digits are the birth date (YYMMDD) and its last digit is odd for male, even for female — and must match it. Drivers must be at least `MIN_DRIVER_AGE` (21, as Malaysia's e-hailing / PSV rules require — `includes/driver_profile.php`). Like name and IC, an approved driver's changes need admin approval. Existing databases: run `database/migrations/010_driver_birth_date_gender.sql` once (it fills both in from each driver's IC).
- **Documents**: at sign-up drivers must upload 4 car photos (front, back, left, right) and 3 documents — the PUSPAKOM inspection certificate, a medical check-up report and their PSV (Public Service Vehicle) licence (photo or PDF, up to 5 MB each). They can replace any of them later from *Licence & vehicle*; admins see them all on the driver's page, and the driver home page reminds drivers of anything missing. The demo drivers come with **SAMPLE** photos and documents in `assets/samples/drivers/` — illustrations and paperwork made up for this project and watermarked “SAMPLE” (generated by `database/samples/make-sample-files.ps1` from `database/samples/sample-files.html`). Existing databases: run `database/migrations/011_driver_medical_psv_documents.sql` once.
- **Admins** see new applications and change requests in the sidebar badge, dashboard banners and the *Profile updates* tab, then approve/reject them on `admin/driver.php` (with a note the driver sees). Admins can also edit any driver directly via *Edit profile*.
- Shared rules (validation, normalising phone/IC/plate, change-request logic) live in `includes/driver_profile.php`, so both sides behave the same. Photos go to `uploads/drivers/` (git-ignored, scripts blocked).

## Project layout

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
