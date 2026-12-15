# Restoran Master

An accessible, open source, bilingual (Turkish and English) web application for a single restaurant, café, meyhane or grill house.

A setup wizard installs it in a few minutes. Once installed, the restaurant has a website, a menu that opens from the QR code on each table, and a management panel for its staff. You can run it as a plain QR menu, or as a complete system where guests order from the QR code, the waiter, kitchen and bar screens work live, bills are split, and an end-of-day report is produced.

This file is the English guide. The Turkish guide is in README.tr.md.

Design and code: Semih Uzunoğlu

## Contents

1. What Restoran Master is and is not
2. Highlights
3. Two ways to use it: with orders, or QR menu only
4. Requirements
5. Installation
6. First steps after installing
7. Addresses and signing in
8. Staff, roles and permissions
9. Managing the menu
10. The QR menu and table security
11. Waiter, kitchen and bar screens
12. Bills, payments, splitting, discounts and surcharges
13. End-of-day reports
14. Reservations and the waiting list
15. Website content
16. Accessibility
17. Settings tabs
18. Email (SMTP)
19. Scheduled tasks (cron)
20. Backups, the System and backups page and the error log
21. Updating
22. Apache and Nginx configuration
23. Security
24. Responsibility and legal compliance
25. Folder structure
26. Frequently asked questions and troubleshooting
27. Contributing, license and credits

## 1. What Restoran Master is and is not

Restoran Master is a PHP application that a business installs on its own server (shared hosting works too). Each installation serves one business. If you have several branches, install it once per branch.

It is built for dine-in service. There is no delivery, no takeaway and no cash on delivery, by design. It does not take card payments online; payments are taken at the till or by the waiter and recorded in the software.

Restoran Master is not a cash register, fiscal device, e-invoice or e-archive system. The bill slip it prints says "Bilgi fişidir, mali değeri yoktur" (in English: "This is an information slip and has no fiscal value"). Legal receipts and invoices come from the business's own cash register and fiscal systems. See "Responsibility and legal compliance" for details.

It is not only for blind users. It was written for everyone, but designed from start to finish to be comfortable with a screen reader, with a keyboard alone and with enlarged text.

The interface and code identifiers are in Turkish; every interface text has an English translation in the language file. The panel address, for example, is /mekan, which means "venue".

## 2. Highlights

- Setup wizard: database details, restaurant name, language, currency, number of tables, administrator account and optional SMTP. It asks "Should orders be taken?" and "Do you serve alcohol?", and can load a ready-made menu with sample prices.
- Ready-made drinks menu: whisky, vodka, rakı, gin, liqueur, wine and beer, with portions such as single, double, 35 cl, 50 cl and 70 cl. All names and prices are samples and can be changed.
- Two languages: the interface is Turkish and English. Every product, category and description can be written in both. Visitors choose their language, and each staff member uses the panel in their own language.
- QR menu: a QR code for every table, printable QR codes, and three table security modes.
- Guests ordering from the QR code, live order status, calling a waiter and asking for the bill.
- Waiter, kitchen and bar screens: they update without reloading the page, play a sound, make a screen reader announcement and warn about delays.
- Bills: opening, moving and merging tables, guest (seat) numbers, course firing, items on the house, discounts, setting the bill manually, surcharges with a stated reason, and splitting the bill by item, by guest, equally or by amount.
- End-of-day reports: produced automatically at the end of the business day or by hand, immutable, with CSV, JSON and printable output.
- Reservations: a two-step form that shows only available times, capacity, approval, cancellation and reminder emails; a waiting list.
- Website: home page, menu, daily menu and campaigns, announcements, guest reviews, a contact page and form, and custom pages added by the administrator.
- Accessibility: navigation without page reloads, a single correct main heading on every page, lists instead of tables, collapsible products, and an accessibility settings button.
- Every feature can be turned on and off in the settings. A disabled feature disappears from the site and the panel, and the server refuses requests to it.
- Per-person permissions: checkboxes decide what each staff member may do.
- Security: prepared SQL statements, CSRF protection, hardened sessions, sign-in and request limits, a content security policy, and no PHP execution in the upload folder. Detailed test results are in the "Security" section.
- Updating: if you turn on the GitHub new version check in the settings, the panel tells you when a new version is out (it is off by default); after replacing the files, one button updates the database, and a backup is taken automatically first.

## 3. Two ways to use it: with orders, or QR menu only

The wizard's question "Sipariş alınsın mı?" (Should orders be taken?) chooses one of these. You can change it later in Settings, Features.

### With orders

- The waiter opens the table. The guest scans the QR code on the table, enters the 4-digit table code the waiter gives them if required, and orders. If you turn guest ordering off, only the waiter enters orders.
- Depending on the product, the order goes to the kitchen screen, the bar screen or straight to the waiter.
- Prepared items show up on the waiter screen as ready to serve.
- The bill is closed at the till or on the waiter's phone, and can be split.
- At the end of the business day, the end-of-day report is produced.

### QR menu only

- The QR code on the table only opens the menu. No table code is asked for, and there is no order button.
- The kitchen, bar, bill, payment and end-of-day screens are switched off.
- The "Call waiter" and "Ask for the bill" buttons can each be turned on separately. If they are on, the waiter screen works to show the calls.
- The waiter takes orders on paper or with the business's own system.

Once this mode is on, orders are refused by the server even from an old table session.

## 4. Requirements

- PHP 8.1 or newer.
- MySQL 5.7 or later, MySQL 8, or MariaDB 10.3 or later.
- PHP extensions: pdo_mysql, mbstring, openssl, dom. Most hosts have these on already.
- Recommended extensions: gd (required for menu images, better with WebP support), curl (only needed if you turn on the GitHub new version check), exif.
- Apache (with mod_rewrite and .htaccess support) or Nginx. The rules Nginx needs are in "Apache and Nginx configuration".
- HTTPS is recommended. Table session and staff cookies are sent as "Secure" over HTTPS.
- Write permission on the yapilandirma (configuration) and yukleme (uploads) folders.

The wizard checks these on its first screen and says what is missing.

## 5. Installation

1. Prepare a database. In your hosting panel, create an empty MySQL or MariaDB database and a user with rights on it. Choose utf8mb4 as the character set.
2. Unzip the archive. Upload the contents of the restoran-master folder to the site's root folder (public_html on most hosts) or to a subfolder.
3. Give write permission to the yapilandirma and yukleme folders. Most hosts already allow this; if not, set the folder permissions to 755 or 775 in the file manager.
4. Open the site's address in a browser. If it is not installed yet, the setup wizard opens by itself. If it does not, add kurulum (setup) to the end of the address.
5. Fill in the wizard:
   - Database server (usually localhost), port, database name, user name and password.
   - Restaurant name, the site's full address (the wizard detects it; leave it if it is correct), an optional phone number, the time zone and the currency.
   - The language of the site and of the panel.
   - Number of tables. Tables can be added and removed later and grouped into areas such as garden, terrace or hall.
   - Should orders be taken? If you say no, the site is installed as a QR menu only.
   - Do you serve alcohol? If you say yes, the ready-made drinks menu is loaded too.
   - Load a ready-made menu? If you say yes, sample dishes and drinks are loaded with sample prices. These prices are only examples; the panel keeps reminding you until you enter your own.
   - Administrator account: full name, user name, optional email and password (at least 10 characters, twice).
   - Email (SMTP): "Set up now" or "Set up later". If later, you enter it in Settings, Email (SMTP).
6. Press "Start installation". The wizard creates the tables, writes the configuration file, deletes itself and locks. If the setup folder could not be deleted, the wizard says so; it stays locked and will not run again, but you should still delete the kurulum folder by hand in your file manager. If the chosen database already contains a Restoran Master installation, the wizard refuses and asks for an empty database.
7. Sign in to the panel. Its address is the site's address followed by /mekan.

If the setup folder is uploaded again by mistake, the wizard says "Already installed" and deletes itself again. You cannot install over an existing installation.

## 6. First steps after installing

1. In Settings, General, upload a logo, favicon and banner. Check the restaurant name and cuisine type.
2. In Settings, Hours and closed days, enter your opening hours and holidays. Reservation times and the "We are open now" notice are calculated from these.
3. In Settings, Contact, enter your phone, WhatsApp, email, address, map link and social media addresses. Fields you leave empty never appear on the site.
4. In Settings, Email (SMTP), enter your mail details and send a test email.
5. On the Menu page, replace the prices with your own. Prices from the ready-made menu are samples. After checking them all, you can confirm the sample prices from the notice at the top of the panel.
6. On the Tables page, edit table names and areas. Print the QR codes from the QR codes page.
7. On the Users page, add waiter, kitchen and bar staff and give them permissions.
8. In Settings, Features, turn off what you will not use.
9. Add the scheduled task command shown in Settings, System to your server's cron. If you do not, the tasks still run as people visit the site.

## 7. Addresses and signing in

- Site: the site's address. The home page, menu, reservations, reviews, contact page and custom pages are here.
- Panel: the site's address followed by /mekan. There is no hidden or invented admin address; it is the same for everyone. The administrator, waiters, kitchen and bar staff all sign in there, and each sees their own screen.
- Table page: each table's QR code opens an address of its own. These are printed from the QR codes page.

Unknown addresses in the panel open the panel's own "page not found" screen; unknown addresses on the site open the site's "page not found" page. These pages are not empty: they show the site's header and footer with buttons back to the home page, the menu and reservations.

## 8. Staff, roles and permissions

There are four roles: administrator, waiter, kitchen and bar.

- The administrator can do everything. User management, settings and the System and backups page belong to the administrator only; these three permissions cannot be given to any other role.
- A waiter's default permissions: the waiter screen, taking orders, opening and closing tables, cancelling, taking payments, marking stock and recording tips.
- Kitchen staff see only the kitchen screen; bar staff see only the bar screen.

Each staff member's permissions can be changed individually. On the user's edit page, choose "Use the role's default permissions" or "Use the permissions I tick below". With the second, permissions are listed as checkboxes in groups. Each group is read as a fieldset with a legend; no tables are used. The groups:

- Screens: waiter screen, kitchen screen, bar screen.
- Tables and orders: taking orders and viewing bills; opening, closing, moving and merging tables; cancelling items and orders (a reason is required); printing QR codes.
- Bill and payment: splitting bills and taking payments; lowering the bill by hand and discounts; items on the house and item discounts; cancelling a payment already taken; recording tips; end-of-day reports and closing the till.
- Menu and stock: editing the menu, prices, bulk price changes and categories; daily stock and "not available today"; daily menu and campaigns.
- Guests: managing reservations; the waiting list; approving and answering reviews; reading contact messages.
- Site content: announcements; custom pages.
- Reports: the daily summary on the panel home page; reports, cancellation and activity logs.

Adding a surcharge can never be given to a waiter; it is for the administrator only.

Permissions are not only hidden from the menu; the server checks them on every request. A staff member who tries something without the permission gets "You do not have permission for this action." If a feature is turned off in the settings, its permission checkbox disappears too.

Everyone can change their own password, email and panel language on the My account page.

### Sign-in security

- After 8 wrong attempts at the same user name from the same place within 15 minutes, that user name is locked from that place for 15 minutes. Other staff in the restaurant can still sign in.
- After 30 wrong attempts from one place within 15 minutes, sign-in from that place is closed for 15 minutes.
- After 50 wrong attempts at one user name from anywhere within 15 minutes, that user name is locked for 15 minutes.
- The same error message is shown for existing and non-existing user names.

## 9. Managing the menu

### Categories

Each category has a Turkish and English name and description, an order, an image, optional serving hours (for example breakfast from 08:00 to 12:00) and a destination. The destination says where orders from that category go: the kitchen, the bar, or straight to the waiter. If the bar screen is off, bar items go straight to the waiter.

Outside its serving hours a category stays visible on the menu, says "Not served right now", and cannot be ordered from.

### Products

- Turkish and English name and description.
- One or more portions: for a single-portion product you need not name the portion. Drinks use portions such as single, double, 35 cl, 50 cl and 70 cl.
- Option groups: single choice such as "Doneness", multiple choice such as "Extras", or "Ingredients to leave out". Each group sets the minimum and maximum number of choices, and each option can have an extra price.
- 14 allergens (gluten, crustaceans, eggs, fish, peanuts, soy, milk, tree nuts, celery, mustard, sesame, sulphites, lupin, molluscs) and diet marks (vegetarian, vegan, gluten free, spicy, chef's recommendation).
- An image and its Turkish and English description (alternative text). If the image is only decorative, tick "Decorative image only", and the screen reader skips it.
- A "not available today" mark and a daily quantity. When the stock runs out, the product becomes "not available today" by itself.
- Price change date: optionally shown on the menu, such as "Price updated: 3 December". Every price change is written to the price history.

On the menu, every product is listed collapsed. A screen reader reads it as, for example, "Chivas Regal 12, collapsed". Expanding it shows the description, allergens, portions and prices, and, if ordering is on, the options and an "Add to cart" button. A single-portion product's price is read even while collapsed. There are "Expand all products" and "Collapse all products" buttons.

### Moving between categories on the menu

At the top of the menu, under the heading "Categories", every category is a link. A screen reader reads each link with its number of items, for example "Meze, 8 items". Tapping a link scrolls to that category and moves focus to the category heading; the screen reader reads the category name and continues from there. Each category ends with a "Back to categories" link.

This was also tested together with navigation without reloads: after coming to the menu from another page, the category links still work. On some restaurant sites, tapping a category scrolls the page but the screen reader's focus stays where it was, so the content is not read. Restoran Master moves focus explicitly to the category heading, so this does not happen.

### Diet and allergen filter

With the filter at the top of the menu, a guest picks marks such as "vegan" or "gluten free", or allergens to avoid such as "no milk". Filtering is done on the server, so it also works with JavaScript off. Categories with no matching products disappear from the list and from the category links, so no link leads nowhere.

### Images

- Product and category images can be JPEG, PNG or WebP, up to 8 megabytes.
- Every menu image is re-encoded: hidden code and the location data phones add (EXIF) are removed, and large images are shrunk. This needs the GD extension on the server; without it, menu images cannot be uploaded.
- The file name is chosen by the software at random.
- The limit for the logo, favicon and banner is 2 megabytes. Large ones are shrunk; small ones are saved as they are, with an image extension.
- The "Simple view: hide images" option in the visitor's accessibility settings hides images.

### Bulk price changes

On the Bulk price change page you raise prices for one category or the whole menu by a percentage or an amount. For a reduction, put a minus sign in front (for example -10). Prices can be rounded to the nearest 1, 5 or 10 lira. Optionally, paid options (such as extra cheese) are changed too.

- "Preview" lists which price will become what, without changing anything yet.
- A change is applied now, or at a future date and time. A scheduled change is calculated from the prices at the moment it is applied. A pending change can be cancelled.
- Every price change (by hand, bulk or import) is written to the price history with who made it.

### Import and export

- The file can be at most 2 megabytes.
- The menu is exported as CSV and JSON. In CSV, text starting with "=", "+", "-" or "@" gets an apostrophe in front so that Excel does not run it as a formula (plain numbers excepted).
- Import uses the same formats. A product with the same name is updated; new products are added.
- Price rule: every price must be a number of zero or more (for example 150 or 150.50). If even one price in the file is invalid, the whole file is rejected, the product is named, and nothing is added to the menu. There are no half-finished imports.
- If the server's post_max_size and upload_max_filesize limits are smaller than the file, the software says clearly that the file is too large.

### Daily menu and campaigns

On the Daily menu and campaigns page you add a "Daily menu" or a campaign: Turkish and English title and text, start and end dates, the days of the week it is shown (every day if empty), its order and whether it is published. Current ones appear on the home page.

## 10. The QR menu and table security

### Tables and QR codes

Every table has a permanent code and QR code. From the QR codes page you print the codes of all tables or of a single table. The software draws the QR codes itself; nothing is sent to an outside service.

If a table's code is renewed, the old printed QR code stops working.

### A table the waiter has not opened

With orders on, if a guest scans the QR code before the waiter has opened the table, they see only the menu. They cannot order. Calling the waiter is off too; if you wish, turn on "allow calling a waiter from a table that has not been opened" in Settings, Orders and QR, in which case at most one call every 5 minutes can come from a table.

### Three table security modes

The "Table security" option in Settings, Orders and QR is there to stop orders from home or from another table.

- No PIN: on a table the waiter has opened, anyone who scans the fixed QR code can order. It is the easiest mode and the weakest. Someone who photographs the QR code can order from home while the table is open. If waiter approval is on, such orders go to the waiter before reaching the kitchen.
- Fixed QR and a 4-digit table code (recommended and the default): when the table is opened, a 4-digit code is created; the waiter tells it to the guests or leaves it on the table. The guest scans the QR code and enters this code. When the bill is closed, the code stops working; reopening the table creates a new code. Wrong attempts are limited: after 5 wrong attempts from one phone, 15 from one place or 20 on one table within 10 minutes, code entry for that table closes for a short time and the guest is asked to tell the waiter.
- Session QR slip: when the table is opened, the waiter prints a small slip with a QR code for that session only. The guest scans it and is not asked for a code. The slip is valid for the whole session and stops working when the bill is closed. It is the safest mode and needs a printer.

### Waiter approval

The "Waiter approval for QR orders" option:

- The first order from each phone goes to the kitchen after waiter approval (recommended).
- All QR orders go to the kitchen after waiter approval.
- No approval; orders go straight to the kitchen.

### The table session on the guest's phone

After a guest joins a table, a table session opens on their phone. It lasts at most as long as chosen in the settings (4 hours by default) or until the bill is closed. When the bill is closed and the table reopened, sessions on old phones stop working.

### Cart and ordering

- The guest expands a product, picks a portion and options, enters a quantity, adds a note if they wish ("no onions") and adds it to the cart. After each addition, a message such as "Added to cart: 2 x Adana kebab. There are 3 items in the cart." is read.
- On the cart page they change quantities, remove items, write a note for the whole order and choose "Send the order".
- Prices always come from the server. A price sent by the browser, or another product's portion, is not accepted.
- On the My orders page, the order status updates live: waiting for waiter approval, preparing, ready, served. When the status changes, the screen reader announces it.
- There is a limit against order flooding: 8 orders per table session and 20 per place within 10 minutes.
- If "Do not take QR orders outside opening hours" is on, guests cannot order while the restaurant is closed.

### Calling a waiter and asking for the bill

On the table page and the menu, the "Call waiter" and "Ask for the bill" buttons are at the very top. The call goes to the waiter screen with a sound and a screen reader announcement. Each can be turned off separately in the settings.

### Wi-Fi details

If a Wi-Fi network name is entered in the settings, it is shown on the table page; if empty, nothing is shown. The password is optional.

## 11. Waiter, kitchen and bar screens

All three screens update without reloading, at the interval chosen in the settings (5, 10 or 15 seconds, 10 by default). If nothing has changed, the server sends an empty reply, so there is no needless load. If the connection drops, the polling interval grows by itself and returns to normal when the connection is back.

### Common features

- A new order is added to the end of the list, collapsed. The list stays in place; where your focus is does not jump.
- When a new order or call arrives, a short sound plays and the screen reader announces something like "Table 5, 3 items". The sound can be switched off with the button at the top of the screen.
- Keeping the screen awake: on tablets and phones the screen can be kept from dimming (if the browser supports it).
- Delay warning: in the kitchen and bar, an item waiting longer than the time set in the settings (20 minutes for the kitchen and 10 for the bar by default) is marked and announced.
- The panel can be added to a phone's home screen as an app (PWA).

### Waiter screen

- Waiting calls and bill requests. The waiter closes a call after attending to it.
- QR orders waiting for approval: approve or reject (with a reason).
- Items ready to serve, marked as served.
- If the bar screen is off, bar items and items set to go "straight to the waiter" appear here.

### Kitchen and bar screens

- Items for that station are listed in order. Each order is read with its table name, time and notes.
- Items are marked "preparing" and "ready". Ready items appear on the waiter screen.
- A kitchen slip can be printed on an 80 mm thermal printer.

### Course firing

With course firing on, items are grouped into courses such as starters, mains and desserts. Mains and desserts go to the kitchen when the waiter starts that course, so dessert is not prepared together with the main course.

## 12. Bills, payments, splitting, discounts and surcharges

### The bill

Opening a table opens a bill. All of that table's orders are written to it. Each order stores the product name and price as they were at that moment; if the menu price changes later, the bill does not.

On the table page:

- Opening a table (with the number of guests), closing it, moving it to another table and merging two tables.
- The waiter entering orders: product, portion, options, quantity, note and guest number.
- Guest numbers: items get numbers such as "guest 1" and "guest 2", and the bill can be split by guest.
- Cancelling items (a reason is required), items on the house and item discounts.
- Bill summary: subtotal, discounts, surcharges, paid, remaining.

### Payments and splitting the bill

- Pay the whole bill.
- Pay an amount: for example 500 lira in cash and the rest by card.
- Split equally: the remaining amount is divided equally among the guests.
- Pay by item: a guest pays only for their own items. Part of an item can be paid too (for example 1 of 3 beers).
- Pay by guest: items with a guest number are paid as that guest's bill.

Rules:

- Paid items are locked. Items added later go to the unpaid part.
- After a payment by amount, splitting by item is switched off, because it is no longer clear which item was paid. Equal splitting and payment by amount carry on.
- You cannot take more than the total. If "pay the whole bill" is pressed on two devices at the same moment, only one payment is recorded.
- A bill cannot be closed until the remaining amount is zero.
- A payment already taken can be cancelled, with a reason, by staff with that permission. The cancellation stays in the log and is never deleted.

### Discounts

- As a percentage or an amount, with a reason.
- A discount given before the first payment is spread proportionally across the whole bill.
- After the first payment, a discount applies only to the remaining balance ("discount on the remaining balance"), so the parts already paid do not change.
- A discount larger than the bill, or above 100 percent, is refused.

### Setting the bill manually

A friend comes in and you want to make a 10,000 lira bill 8,000. With "Set the bill manually" you type the new total. The difference is recorded automatically as a discount (if the total went down) or a surcharge (if it went up). A reason is required. The total cannot go below the amount already paid. By default only the administrator can do this; you can give a staff member the "lowering the bill by hand and discounts" permission. Raising the total counts as a surcharge and stays with the administrator.

### Surcharges

Only the administrator can add one, and a reason is required. The software never adds a service charge by itself. In Türkiye, charging a service fee, cover charge or similar fee that is not on the menu is against the regulations; the surcharge feature is meant only for special cases agreed with the guest.

### Tips

A tip is recorded separately, never added to the bill: the amount, the payment method and which waiter it belongs to. It shows separately in reports. A tip that is already in an end-of-day report cannot be undone.

### The bill slip

A bill slip can be printed for a table or a guest. It shows the business name, the table, the items, discounts, payments and the remaining amount. At the bottom it always says "Bilgi fişidir, mali değeri yoktur" (This is an information slip and has no fiscal value). You can add your own text at the bottom in the settings.

### Logs

Every cancellation, discount, item on the house, surcharge, payment cancellation, table move and merge is logged with who did it and when. These logs cannot be deleted from the panel.

## 13. End-of-day reports

End-of-day reports exist only when orders are on and the feature is enabled.

- You set the business day's end time (05:00 by default). For a place that stays open after midnight, a sale at 02:00 belongs to the previous business day.
- At the end of the business day the report is produced by itself. You can also produce it during the day with "Close the day now", and enter the cash counted in the till at that moment.
- Reports cannot be changed. A bill from a closed day cannot be reopened, and a tip from that day cannot be undone. If a payment from a closed day is cancelled later, the cancellation is shown in the next report under "Later changes".
- If two people try to close the day at the same moment, only one report is produced; the second is told "This business day has already been closed."
- For an automatically produced report, the cash count can be entered once afterwards; it cannot be changed a second time.
- The report contains: the period, the number of bills closed and guests, the average table time, gross sales, items on the house, discounts, surcharges, net sales, cancelled items, collections by payment method, the cash that should be in the till, the cash counted and the difference, later changes, sales by staff member and by table, tips (never added to bills), tables still open at closing, and the average preparation time in the kitchen.
- Reports are kept for 60 days. In the settings you can choose 30, 60, 90, 180 or 365 days. Older reports are deleted by themselves.
- Each report can be downloaded as CSV or JSON, or opened as a printable page. The printable page becomes a PDF with the browser's "Save as PDF" option.
- Optionally, each report is emailed to the notification address when it is produced.

At the top of every report and every downloaded file, whatever the panel language, this notice is printed in Turkish and in English:

"This report is based solely on orders taken through this software. It does not include orders taken outside the software. It is not an official document and does not replace a Z report or any fiscal document."

The reason is simple: no guest can be forced to use the software. When a group arrives who do not use phones, the waiter can take their order on paper. Those orders are not in the report. The legal end-of-day report (Z report) comes from the business's cash register.

## 14. Reservations and the waiting list

### The reservation form

The form has two steps and works without JavaScript:

1. The guest picks the day and the number of people.
2. Only the available times for that day are listed. The guest picks a time and, optionally, an area (garden, hall and so on), enters their name, phone, optional email, the number of high chairs, whether someone in the party uses a wheelchair and a note, agrees to the processing of personal data, and sends it.

Available times are calculated from the opening hours, closed days, the number of people who can be seated by reservation at the same time (capacity), how long a reservation holds a table, how long before closing the last reservation can start, and how many minutes ahead a reservation for today must be made. Past days, days beyond the limit (60 days by default), invalid times and party sizes outside the limits are refused.

At most 5 reservation requests per hour can be sent from one place. The form has an invisible trap field to catch bots.

### Approval and emails

- If "I approve reservations myself" is on, new reservations wait as "pending" and are approved or rejected in the panel. If it is off, available times are approved automatically.
- If the guest gave an email, they receive received, approved, rejected and cancelled emails. The confirmation email has a cancellation link.
- The cancellation link works until the number of hours before the reservation set in the settings (for example 2 hours).
- A reminder email can be sent the day before.
- A new reservation sends an email to the notification address.

### Reservations in the panel

Listed day by day. Reservations taken by phone are added in the panel; they are approved at once and are not bound by the time limits. A table can be assigned to a reservation, with suitable tables suggested first. The status can be changed (arrived, no-show, cancelled).

### The waiting list

For walk-in guests without a reservation: name, party size, optional phone and note ("wants the terrace", for example). The list shows when each party joined. When a party's turn comes, choose "Seat"; if a free table is chosen, the table is opened at the same time. Without the permission to open tables, they are marked as seated without choosing a table. A party that leaves is removed from the list.

## 15. Website content

### Home page

The restaurant's name, a welcome text, today's opening hours and the "We are open now" notice, current campaigns, announcements, the average review score, and buttons to the menu, reservations and contact.

### About us

If the about text in Settings, Texts is filled in, the About us page and its menu link appear; if empty, neither appears. The text can be plain, Markdown or HTML.

### Announcements

Listed on the Announcements page. Each announcement has a Turkish and English title and text, and an optional last day; after that day it is unpublished. An announcement can also be shown as a pop-up when visitors arrive. The pop-up can be closed with the keyboard and a screen reader, focus stays inside it, and when it closes focus returns to where it was. The same announcement is shown to a visitor only once.

### Custom pages

Added only by the administrator (or staff given the "custom pages" permission). For example "Our events", "Live music", "Our story".

- Turkish and English title and content.
- Format: plain text, Markdown or HTML. Code blocks are supported.
- HTML is sanitized: script, iframe, form, style, event attributes (such as onclick) and addresses starting with javascript or data are removed. Allowed tags are headings, paragraphs, lists, links, images, quotes, code, tables (only for content that really is a table) and similar formatting tags.
- You choose whether the page appears in the site menu. Its address has the form sayfa/page-name.

### Reviews

A guest writes their name, a score from 1 to 5 and a comment. It is published once the administrator approves it. The administrator can reply. At most 3 reviews per day can be sent from one place, and the form has a trap field.

### Contact

The contact page shows the phone, WhatsApp, email, address, map and social media details, the opening hours and a contact form. Every field left empty in the settings does not appear on the page at all. Messages from the form are read in the panel and can also be emailed to the notification address.

### Search engines

The site generates a sitemap (sitemap.xml) and robots.txt by itself. The home page and menu carry schema.org data (restaurant details, opening hours, menu). Each page has its own title and description. The panel is closed to search engines.

## 16. Accessibility

Every screen of Restoran Master was written to be used with a screen reader (NVDA, JAWS, TalkBack, VoiceOver) and with a keyboard alone.

- Navigation without page reloads: always on, it cannot be turned off. Following a link or a menu button changes only the content. While it changes, "Page loading" is announced; when the new page arrives, focus moves to the main heading (h1) and the page's name is read. The browser's back and forward buttons work. In-page links (category links, tables of contents and so on) are not affected by this system and always go to the right place.
- Every page has a single main heading and properly ordered subheadings.
- Lists are given as headings and lists instead of tables. Tables are used only in custom pages, when the content really is a table.
- Products are details and summary elements; a screen reader reads them as "collapsed" and "expanded".
- Forms: every field has a label. If a field is missing or wrong, an alert box opens, the problem is stated and focus moves to the field.
- Notifications are both shown and announced to screen readers.
- Colour contrast is sufficient, and the focus outline is always visible.
- Nothing is conveyed by colour alone.
- The "Call waiter" button is always at the top of the table page.

### The accessibility settings button

At the bottom of every page there is an "Accessibility settings" button. Choices are remembered on that device:

- Larger and smaller text.
- High contrast.
- Dark theme.
- Simple view: hide images.
- Wider line spacing.
- Prominent focus outline.
- Stop animations.
- Reset settings.

## 17. Settings tabs

The Settings page is divided into tabs. Each tab saves its own form.

- General: restaurant name, short slogan, search engine description, cuisine type, currency and currency code, the default language of the site and the panel, whether visitors may change language, logo, favicon and banner.
- Hours and closed days: weekly opening hours, time zone, how the time is calculated, closed days.
- Features: on and off boxes for every feature (below).
- Orders and QR: table security, waiter approval, calls from unopened tables, table session length, no orders outside opening hours, how often staff screens refresh, delay warning times, the business day's end time, end-of-day report retention and email, Wi-Fi details, the text at the bottom of the bill slip, and the allergen note under the menu.
- Reservations: manual approval, capacity, time slot interval, how long a reservation holds a table, maximum party size, how many days ahead, minimum notice for today, earliest reservation time, cancellation deadline, last reservation before closing, required email, reminder, the areas guests can choose, the reservation page's description and the text of the personal data consent box.
- Contact: phone, WhatsApp, email, address, map link, the contact page's description, message notification, Google business profile and social media addresses. Empty fields do not appear on the site.
- Email (SMTP): server, port, encryption, user name, password, sender name and address, reply-to address, notification address, and a test email.
- Texts: home page title and welcome text, the About us page and its format, the short text at the very bottom of the page, and the maintenance mode text; all in Turkish and English.
- System: the site's full address, maintenance mode, the GitHub new version check (off by default), and the scheduled task commands.

### Boxes on the Features tab

- Orders, bills and payments (if off, the site works as a QR menu only).
- Guests may order from the QR menu themselves.
- "Call waiter" button at the table.
- "Ask for the bill" button at the table.
- Separate bar screen (if off, bar items go straight to the waiter).
- Course firing: mains and desserts go to the kitchen when the waiter starts them.
- Guest numbers on items and splitting the bill by guest.
- Delay warnings in the kitchen and bar.
- End-of-day reports and closing the till.
- Tip records (never added to the bill).
- Daily stock quantities ("not available today" can be marked even when off).
- Show the product's last price change date on the menu.
- Reservations.
- Waiting list.
- Reviews.
- Contact form.
- Visitor counter (no personal data, only a daily count).

Order-related features count as off while orders are off. A disabled feature does not appear on the site or in the panel menu, its permission box disappears, and requests to it are refused by the server.

### Maintenance mode

When it is on, visitors see a maintenance page and staff keep working in the panel. During an update the site enters maintenance mode by itself and leaves it when finished.

## 18. Email (SMTP)

Emails are sent for: reservation received, approved, rejected, cancelled and reminder; new reservation and new contact message notifications; end-of-day reports; test emails.

Without SMTP, emails go out with the server's own mail function (PHP mail) and often land in spam. It is better to use the mail account your hosting provider gives you:

- Server: for example mail.yoursite.com.
- Port: usually 587 for TLS (STARTTLS), 465 for SSL.
- User name: usually the email address itself.
- Password: stored encrypted in the database.
- Sender address: should be on the same domain as the SMTP user.

After saving, check with "Send test email". If no connection can be made, or the user name and password are refused, the reason is shown on screen.

Line breaks cannot be smuggled into email headers; line breaks added to name, subject or email fields in forms are removed or the field is refused.

## 19. Scheduled tasks (cron)

Some jobs have to happen at certain times: producing the end-of-day report, reservation reminders, applying scheduled bulk price changes, resetting daily stock, cleaning old records and expired reports, and automatic backups.

Without cron, these jobs run as people visit the site. But if nobody visits at night, the report is produced on the first visit in the morning. For more regular timing, add one of the commands shown in Settings, System to your server's cron to run every hour. There are two options:

- If you can run PHP commands on the server: php with the cron.php file in the site's folder.
- If you cannot: wget with the cron address shown in the settings, which contains a secret key.

Example (every hour; replace the folder path with yours):

```
0 * * * * php /home/user/public_html/cron.php
```

The cron address does not work without the key or with a wrong one. If you think the key has leaked, create a new one in the settings; the old address stops working.

## 20. Backups, the System and backups page and the error log

The System and backups page is for the administrator only.

- Server information: PHP version, database version, required extensions, folder permissions, whether the setup folder is still there, and HTTPS. Anything missing is stated clearly.
- Backups: a backup takes all of the software's tables (menu, tables, bills, reservations, users, settings) as a single SQL file. A backup is taken automatically before a database update. The 10 newest backups are kept. Backups live in the configuration folder under unguessable names; they cannot be opened by typing an address, and can only be downloaded from this page with an administrator session. Every download is logged. Uploaded images are not part of the backup; download the yukleme folder separately.
- Error log: PHP warnings and errors are written to yapilandirma/hata-kaydi.php. This file cannot be read in a browser; it is shown in the panel and can be cleared.
- A "Run scheduled tasks now" button.

To restore a backup, import the backup file into the database with phpMyAdmin or a similar tool in your hosting panel.

## 21. Updating

The GitHub new version check is off by default. While it is off, the software never sends any request out, and the panel shows no version notice. You can turn it on by ticking "GitHub new version check" on the System tab of the Settings page. While it is on, the software checks the latest release of the semihu35/restoran-master repository on GitHub once a day. If there is a newer version, the panel says so at the top. If no answer comes within 3 seconds the check is silently skipped, so it never slows the site down. Without curl on the server, PHP's allow_url_fopen is tried instead; if neither is available, no check is made.

Steps to update:

1. On the panel's System and backups page, take a backup. Backing up the files and database from your hosting panel is also recommended.
2. Download and unzip the new version.
3. On the server, do not touch the yapilandirma and yukleme folders. Your configuration file, backups and uploaded images are there.
4. Delete all other files and folders (cekirdek, sayfalar, mekan, api, dil, varliklar, index.php, cron.php, .htaccess and the rest).
5. Upload the new version's files, without uploading or overwriting the yapilandirma and yukleme folders. You do not need to upload the kurulum folder; if you do, it says "Already installed" on first visit and deletes itself.
6. Sign in to the panel. If the database needs updating, the panel opens the "Update the database" page. Meanwhile, visitors see the maintenance page.
7. Press "Update the database". A backup is taken first, then the tables are brought up to the new version. It usually takes a few seconds. When it finishes, the site opens again. If the backup cannot be taken, the update stops; you can take a backup by hand from your hosting panel and tick the box to continue without a backup.

The update steps can be run again; if one is interrupted, pressing the button again is safe. The list of changes is in CHANGELOG.md.

## 22. Apache and Nginx configuration

### Apache

The .htaccess files in the archive do everything needed:

- Directory listing is off.
- Folders such as cekirdek, sayfalar, dil, yapilandirma and kurulum cannot be opened in a browser.
- .md, .sql, .log, .bak, .ini, .lock, .sh and .zip files and files whose names begin with a dot cannot be opened.
- PHP does not run in the yukleme folder.
- Unknown addresses go to the site's or the panel's "page not found" page.
- Security headers (X-Content-Type-Options, Referrer-Policy, X-Frame-Options) and cache lifetimes.

If the site is in a subfolder and addresses do not work, uncomment the RewriteBase line in the root .htaccess file and write your folder path.

Some FTP programs hide .htaccess files. Turn on "show hidden files" when uploading, otherwise the .htaccess files may not be uploaded.

### Nginx

Nginx does not read .htaccess files. Add these rules to your server configuration for the same protection. For PHP, use your own server's fastcgi_pass line. If the site is in a subfolder, add the folder name to the start of the paths.

```
server {
    listen 80;
    server_name example-restaurant.com;
    root /var/www/restaurant;
    index index.php;
    charset utf-8;

    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "same-origin" always;
    add_header X-Frame-Options "SAMEORIGIN" always;

    # Hidden files and document, backup and log files
    location ~ /\. { deny all; }
    location ~* \.(md|sql|log|bak|ini|lock|dist|sh|zip)$ { deny all; }

    # Folders that must not be opened from a browser
    location ^~ /cekirdek/ { deny all; }
    location ^~ /sayfalar/ { deny all; }
    location ^~ /dil/ { deny all; }
    location ^~ /yapilandirma/ { deny all; }

    # No PHP in the upload folder
    location ^~ /yukleme/ {
        location ~* \.(php|phtml|phar|php\d)$ { deny all; }
        try_files $uri =404;
    }

    # robots.txt and the sitemap are produced by the software
    location = /robots.txt { rewrite ^ /index.php?yol=robots.txt last; }
    location = /sitemap.xml { rewrite ^ /index.php?yol=site-haritasi.xml last; }

    # Unknown panel addresses go to the panel's "not found" page
    location /mekan/ {
        try_files $uri $uri/ /mekan/bulunamadi.php;
    }

    # Unknown site addresses go to the site's "not found" page
    location / {
        try_files $uri $uri/ /index.php?yol=bulunamadi-sayfa&$args;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
```

After installation the kurulum folder deletes itself. If it could not, delete it by hand or add this to the Nginx configuration:

```
location ^~ /kurulum/ { deny all; }
```

### PHP settings

Menu images can be up to 8 megabytes. If the server's upload_max_filesize and post_max_size are smaller, large images cannot be uploaded; the software then says the file is larger than the server's limit. Setting both to at least 10M in your hosting panel is recommended.

## 23. Security

### What was done

- All database queries use prepared statements. There is no SQL injection.
- Every value printed to the page is escaped. HTML in custom pages goes through an allowlist sanitizer.
- Content security policy (CSP): no inline JavaScript runs on the pages.
- Every form and every action needs a CSRF token bound to the session.
- The session cookie is HttpOnly and SameSite, and Secure over HTTPS. The session ID is renewed on sign-in, a session ID forced from outside is not accepted, and signing out deletes the session completely.
- Passwords are stored hashed (password_hash). The SMTP password is stored encrypted in the database.
- There are request limits on sign-in, table codes, orders, calls, reservations, reviews and the contact form.
- Only the address the server itself sees is used as the visitor's address; a fake X-Forwarded-For header cannot get around the limits.
- Permissions are checked on the server on every request.
- Money operations lock the database rows. Two payments arriving at the same moment cannot overpay, an unpaid bill cannot be closed, and the last item in stock cannot be sold twice.
- Uploaded menu images are re-encoded, the software chooses the file name, and PHP does not run in the upload folder.
- Backups and the configuration file cannot be downloaded through a browser address.
- Formula injection is prevented in CSV exports.
- Line breaks cannot be smuggled into email headers.
- The return address when changing language can only be a page of the site itself; there is no redirect to another site.
- After installation the wizard locks and deletes itself.

### Known limits

- In "No PIN" mode, someone who photographs the QR code can order from home while the table is open. Waiter approval catches this, but the PIN or slip mode is the safest choice.
- In PIN mode, someone with a photo of the QR code can enter wrong codes from home and lock that table's code entry for a short time. If this happens, the waiter can switch to the session slip mode.
- If the site is behind Cloudflare or another proxy, the software sees all visitors as coming from the proxy's address, and the limits kick in sooner. In that case the server needs a setting that passes on the real visitor address (mod_remoteip for Apache, real_ip for Nginx). For security, the software does not trust the X-Forwarded-For header itself.
- After 50 wrong attempts on the administrator's user name within 15 minutes, the administrator also cannot sign in for 15 minutes. This is a deliberate choice to stop password guessing.
- If you use Nginx and do not add the rules above, the configuration and backup folders are not protected.

### Reporting a vulnerability

If you find a vulnerability, please report it privately to the repository owner before opening a public issue. Details can be shared after the hole is fixed and a new version released.

## 24. Responsibility and legal compliance

Restoran Master is software. The business that installs and uses it is responsible for all of its own legal obligations. The developer of the software cannot be held responsible for them. In particular:

### Printed menu and price list

In Türkiye, restaurants, cafés and similar businesses must display their price list at the entrance and on the tables (or in a printed menu given to the tables). A QR menu does not replace the printed price list; it is an extra convenience. Preparing the printed menu, keeping it current and displaying it as the rules require is the business's responsibility. Restoran Master does not produce a printed menu and is not responsible for its existence or accuracy.

### Accuracy of prices

The business enters and updates the prices on the menu. The prices in the ready-made menu loaded during setup are examples only and must not be used without replacing them with real prices. Keeping the menu prices consistent with the prices on the bill, and changing prices on time, is the business's responsibility.

### Service charges and surcharges

In Türkiye, charging a service fee, cover charge, table charge or similar fee that is not on the menu and price list is against the regulations. Restoran Master never adds a charge by itself. Only the administrator can use the surcharge feature, and only with a stated reason. Using it within the rules is the business's responsibility.

### Receipts, invoices and cash registers

Restoran Master is not a cash register, fiscal device (ÖKC), e-invoice, e-archive or e-adisyon system, and produces no fiscal documents. The bill slip it prints says "Bilgi fişidir, mali değeri yoktur" (This is an information slip and has no fiscal value). Issuing legal receipts and invoices, using a cash register and complying with tax law are the business's responsibility.

### End-of-day reports

The end-of-day report contains only orders taken through this software. It does not include orders taken outside the software. It is not an official document and does not replace a Z report or any fiscal document. The legal end-of-day report comes from the business's cash register.

### Personal data (KVKK and similar laws)

Restoran Master stores guests' names, phone numbers and emails for reservations, the waiting list, the contact form and reviews; staff names and account details; and visitor IP addresses for security. The business is the data controller for this data. Compliance with Türkiye's Personal Data Protection Law No. 6698 (KVKK), or the equivalent law in your country, is the business's responsibility, including preparing and publishing a privacy notice (for example as a custom page), consent processes, retention and deletion periods, server security and registration with the authorities (VERBİS in Türkiye). The consent box on the reservation form is only a tool; the wording belongs to the business.

### Allergen and ingredient information

The business enters the allergen and diet information for its products and is responsible for its accuracy. The allergen note on the menu (by default "If you have an allergy, please tell our waiter before ordering") can be changed in the settings.

### Alcoholic drinks

Licences, age limits, sales hours and advertising rules for alcoholic drinks are the business's responsibility.

### Server, backups and security

Securing the server the software runs on, keeping it up to date, the HTTPS certificate, regular backups and the security of administrator passwords are the business's responsibility.

### No warranty

The software is provided "as is". The developer cannot be held liable for any direct or indirect damage, data loss, loss of income or legal sanction arising from its use. See the LICENSE file for details.

## 25. Folder structure

- index.php: the site's entry point. All visitor pages open through it.
- cron.php: scheduled tasks.
- api: data endpoints for the live screens and the order status.
- cekirdek (core): the core of the software (database, sessions, menu, orders, bills, reservations, end-of-day, email, security and more). Not reachable from a browser.
- sayfalar (pages): visitor pages. Not opened directly from a browser.
- mekan (venue): the management panel and staff screens.
- dil (language): the English language file. Turkish texts are in the code; their English versions are in en.php.
- varliklar (assets): the stylesheet and JavaScript files.
- kurulum (setup): the setup wizard. Deleted after installation.
- yapilandirma (configuration): the configuration file (created during setup), the error log and backups. Not reachable from a browser, and not deleted when updating.
- yukleme (uploads): uploaded images. PHP does not run here, and it is not deleted when updating.
- README.md, README.tr.md, CHANGELOG.md, CONTRIBUTING.md, LICENSE: documentation.

### Adding another language

Interface texts are written in Turkish in the code and translated with the t() function. To add a language, create a new file based on dil/en.php and add it to the language options. If you would like to contribute, see CONTRIBUTING.md.

## 26. Frequently asked questions and troubleshooting

### The setup page does not open, or I get a blank page or a 500 error

Check the PHP version; it must be 8.1 or newer. You can change it in your hosting panel. If the error continues, look at your host's error log.

### Addresses do not work; every page says "not found"

On Apache, mod_rewrite may be off, or the .htaccess file may not have been uploaded. If the site is in a subfolder, edit the RewriteBase line. On Nginx, add the rules above.

### Emails are not sent, or land in spam

Set up SMTP and send a test email. Make sure the sender address is on the same domain as the SMTP account.

### Images will not upload

The server needs the GD extension; the System and backups page shows whether it is there. If the file is larger than 8 megabytes, or the server's upload limit is smaller, the software says so. Use JPEG, PNG or WebP.

### A guest sees "Your table has not been opened yet"

With orders on, guests cannot order until the waiter opens the table. Once the waiter opens it, the guest can carry on.

### A guest was locked out while entering the table code

Too many wrong attempts were made. They can try again in a few minutes. If it happens often, switch table security to the session slip mode.

### A staff member cannot sign in; it says "too many attempts"

They can try again after 15 minutes. If they forgot their password, the administrator sets a new one on the Users page.

### I forgot the administrator password

Open the database in your hosting panel (phpMyAdmin), and in the kullanicilar (users) table replace the password field of the administrator's row with a new value created by PHP's password_hash function. If you are not sure how, ask your hosting provider for help.

### The end-of-day report is produced in the morning

Cron is not set up. The report is produced on the first visit; to have it on time, set up cron. The report is still calculated for the correct business day and time range.

### The time looks wrong

Check the time zone in Settings, Hours and closed days. If the server's time zone data is broken, use "how the time is calculated" to set the offset by hand.

## 27. Contributing, license and credits

### Contributing

Bug reports and feature suggestions are welcome in the issues section of the GitHub repository. Read CONTRIBUTING.md before contributing code. Every change is recorded in CHANGELOG.md.

### License

License information is in the LICENSE file. The "Tasarım ve kodlama: Semih Uzunoğlu" (Design and code: Semih Uzunoğlu) credit and its link at the bottom of the site must be kept.

### Credits

Design and code: Semih Uzunoğlu (semihuzunoglu.com)

Restoran Master builds on the setup wizard, settings and accessibility approach of the same developer's Radyo Master project.
