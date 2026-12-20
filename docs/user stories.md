# Book Borrowing App – User Stories file v1.0 (English summary)
 
Summary of the team's Arabic file "ملف قصص المستخدم – النسخة 1.0" (39 pages, December 2026), uploaded 2026-12-09. It is the team's agreed reference before coding; any later change is issued as a new version (1.1, 1.2, ...). It sits on top of the course spec (`course/library-project-spec-2026-2027.md`).
 
Team: Haidar and Hussein (backend); Baraa, Obada, Yousef (frontend).
 
Story codes: US = a story the team commits to; OP = optional extra. Story types: mandatory / basic / additional (graded by the course file), supporting (ungraded but needed for a graded story), optional.
 
## Naming (English names used in code; the team may rename if everyone agrees)
Borrower, Library Owner, Mobile App (borrower), Dashboard (owner's web app; the course file calls it "web app"), Category (each book has exactly one), Available Quantity, Price (a fixed borrowing fee for the whole period, not per day), Cart, Order (one or more books, with a return date per book), Due Date, Order Status, Payment Status, Returned (a flag on one book in an order), Overdue (optional), E-Wallet, Transaction Number, Push Notification, Scheduled Job, Firebase.
 
## General rules
### Roles
- Borrower: mobile app; registers with own mobile number; browses/searches; adds to cart and favorites; places orders with a return date per book; sees own orders and their status only and changes no status (teacher's correction); gets return reminders; can switch app language.
- Library Owner: dashboard; a single account that already exists in the database (no sign-up page); adds books and categories, searches, views and edits books; the only one who changes order status and payment status and records returned books; gets new-order notifications; sees reports.
 
### Automatic server behaviour
- Validate an order on confirmation (info complete, books available).
- Decrease quantity when an order becomes "Shipped"; increase it when "Returned" is pressed for a book.
- Send return reminders every morning.
- Count new (unseen) orders for the dashboard bell.
 
### Order statuses (forward only, no skipping, no going back)
Preparing → Shipped → Delivered. Statuses mirror real-world events; the owner records them by pressing buttons (no real delivery in testing/interview).
- Borrower confirms → "Preparing".
- Owner presses "Shipped" → quantity of each book −1.
- Owner presses "Delivered" (the borrower has the books) → the borrowing period and reminders start.
- Owner presses "Returned" next to each book (only when the order is Delivered) → quantity +1, actual return date recorded.
- "Delivered" is a status of the whole order; "Returned" is per book, not an order status.
 
### Payment status
Every order starts "Unpaid"; can only change to "Paid"; only the owner changes it; independent of order status.
 
### Payment options (team picks one)
1. Cash on delivery only: the borrower enters nothing about payment.
2. Cash on delivery or wallet transfer: borrower picks the method; for a transfer the app shows the library's fixed wallet number (stored on the server), and the borrower must type the transaction number (required for transfers; the server only checks it is not empty). No bank card numbers ever. Code names: CashOnDelivery, WalletTransfer.
 
### Quantity rules
- On add, quantity ≥ 1; on edit, 0 is allowed (out of stock, waiting for copies).
- Borrower sees only "available"/"unavailable"; owner sees the exact number.
- A book with quantity 0 stays visible, marked "currently unavailable", with the cart button disabled.
- Server checks availability of every book on order confirmation and rejects the order if any is unavailable.
- Quantity −1 per book on "Shipped", +1 on "Returned". Copies are not tracked individually.
- Second availability check on "Shipped": team decision, recommended (otherwise quantity can go negative when two Preparing orders want the last copy).
 
## Mandatory level (9 marks)
- US-01 Borrower sign-up (2): name, mobile, password. Mobile is 10 digits starting with 09 (clear error otherwise); unique (message if already used); no SMS code; password ≥ 8 chars; logged in directly after sign-up.
- US-02 Borrower login/logout (2): mobile + password; one generic error ("mobile number or password is incorrect"); stays logged in after closing the app until logout; logout button in the profile page; after logout no inner page is reachable.
- US-03 Owner login/logout (supporting): account pre-seeded; no sign-up page; login by email OR mobile + password (team decides); credentials written somewhere visible to the team for testing and the interview; no dashboard page without login; optional rule: borrower accounts can't enter the dashboard and the owner can't use the app as a borrower (team decides).
- US-04 Add book (2): six required fields: name, category (picked from a list), author, available quantity (integer ≥ 1), price (> 0), description; message next to an empty field; appears in the app under its category on open/refresh. If the optional cover image is built it becomes a 7th field.
- US-05 Add category (supporting): default categories exist from the first run (e.g. novels, science, history, children); category names are unique (message if it exists); appears immediately in the add-book list and in the app on refresh.
- US-06 Edit book (supporting): any of the six fields, same rules as add, except quantity may be 0; changes appear in the app on refresh; **old orders keep the price they were ordered at**.
- US-07 Browse by category (3): home shows categories; tapping one shows its books with name, author, price, available or not; out-of-stock books stay visible; empty category → message; tapping a book opens details.
 
## Basic level (9 marks)
- US-08 Search (2; app and dashboard): one search box with three options above it: book name (default), author, category; partial matches; same info as browsing; no results → message; case-insensitive in English; the dashboard has a table of all books with the search box above it, leading to editing.
- US-09 Book details (2; app and dashboard): name, category, author, price, description; borrower sees available/unavailable, owner sees the exact count; borrower has "Add to cart" (disabled if unavailable) and the favorites heart; owner has an "Edit" button.
- US-10 Place an order (2; app): add to cart from details, **one copy of each book only** (message if already in cart); in the cart: remove books and set a return date per book between tomorrow and 30 days from the order day; delivery address in **four fields: city, area, street, details** (prefilled if saved in profile, OP-03); with payment option 2 the borrower picks the method; total shown before confirming (sum of book prices); on confirm the server checks completeness and availability, then accepts with "Preparing" + "Unpaid" and empties the cart; an unavailable book → rejected with a message naming it; the cart persists if the app is closed before confirming.
- US-11 My orders (2; app; changed per teacher's correction): list, newest first; each shows number, date, book count, total, status, payment status; details show books with each due date, address, payment method; view only, no status changes; returned books show "Returned"; empty → message; a colour per status (e.g. orange Preparing, blue Shipped, green Delivered).
- US-12 Manage orders (1; dashboard): list of all orders, newest first, with number, borrower name and mobile, date, total, status, payment status; filter by status; details show books with due dates, address, payment method and transaction number if paid by transfer; status moves forward only without skipping; payment Unpaid → Paid only; on "Shipped" the quantity of each book −1 automatically (required by the course file); second quantity check is a team decision; confirmation dialog before every change (it can't be undone); changes appear for the borrower on refresh.
- US-13 Record a returned book (supporting; dashboard): in order details a "Returned" button next to each not-yet-returned book, shown only when the order is "Delivered"; pressing it marks the book returned **with the actual return date** and increases quantity by 1; confirmation dialog first; no more reminders for that book; the borrower sees "Returned" next to it.
 
## Additional level (9 marks)
- US-14 Return reminders (with US-15: 3 marks; app): push notification even when the app is closed (usually Firebase; may need a VPN in Syria, so test early); three reminders per book: 3 days before, 1 day before, and on the due date (adjustable); text includes the book name and time left; only for books whose order is "Delivered" and not returned; a daily scheduled job at a fixed morning hour (e.g. 9:00); **the same reminder is never sent twice**, even if the job runs twice in a day; in-app notifications page, newest first, keeping every reminder even if deleted from the phone; unread count on the notifications icon; tapping a notification opens the order details.
- US-15 New-order notification for the owner (dashboard): a bell at the top of every dashboard page with the count of new orders not yet opened; tapping it lists them (number, borrower name, time); tapping one opens its details; an order counts as seen when its details are opened (count −1); the count refreshes automatically about every 30 seconds without reloading (polling or server push, team decides); no notification outside the dashboard.
- US-16 Add/remove favorite (with US-17: 1 mark; app): heart on the details page; first tap adds (filled heart), second removes; unavailable books can be favorited; favorites are stored on the server per account.
- US-17 Favorites page (app): easy to reach (frontend decides where); same info as browsing; tapping opens details; unavailable books stay with "currently unavailable", updating automatically when back in stock; empty → message; **sorted by time added, newest first**; a heart next to each book removes it without opening details; if optional book deletion is built, deleted books disappear from favorites.
- US-18 App language (3; the team chose the mobile app): language button in profile or settings, and also on the login and sign-up pages; **Arabic is the default on first install**; all UI texts change including status and payment-status names; server messages and reminders stay Arabic unless OP-08/OP-09 are built; RTL for Arabic, LTR for English (whole layout flips); the choice is remembered; book names, descriptions, authors and category names are not translated.
- US-19 Borrowed books report (with US-20: 2 marks; dashboard; the team chose the owner): reports page with both reports (stacked or tabs, team decides); period from–to inclusive, with quick options ("this week", "this month"), default "this month", one period for both reports; start after end → message; shows the number of borrowed books in the period (counts books, not orders: each book in an order = one borrowing, since an order holds one copy per book), **counted by the order date, not the Shipped date**; below it the top 5 most borrowed books (adjustable) with counts; no borrowings → message; a chart is optional.
- US-20 Orders report (dashboard): total orders in the period; how many are Preparing, Shipped, Delivered; how many Paid and Unpaid; counted by order date and shown with their current status; none → message; chart optional (e.g. pie by status).
 
## Optional extras (no marks; only after all mandatory, basic and additional stories are done)
Priority items (mentioned in the course file's intro without marks): OP-01, OP-02, OP-03, OP-05.
 
Mobile app:
- OP-01 Edit name (priority): from the profile; name not empty; the mobile number can't be changed.
- OP-02 Change password (priority): from the profile; ≥ 8 chars; the old password is required first.
- OP-03 Save delivery address (priority): the same four fields as the order; prefilled in the order page.
- OP-04 Profile picture: lowest priority (needs image upload and storage).
- OP-05 Borrowing history (priority): separate page with returned books only, each with borrowed date and returned date, newest first; tapping opens details to borrow again.
- OP-06 Order status notification: push and saved in the notifications page when the owner sets "Shipped" or "Delivered".
- OP-07 Heart on book cards in browse/search lists.
- OP-08 Server messages in the chosen language: the app sends the language with each request, or the server sends error codes the app translates.
- OP-09 Reminders in the chosen language: the app tells the server the language whenever it changes, stored in the borrower's account.
 
Dashboard:
- OP-10 Book cover image: optional 7th field on add/edit; default image if none; shown in browse, search, details, favorites; JPG/PNG, about 2 MB max.
- OP-11 Delete book: allowed only if the book has no active orders (Preparing, Shipped, or Delivered and not returned); confirmation first; disappears from the app, search and favorites; old orders and reports still show its name, so it is hidden from lists but **not removed from the database**.
- OP-12 Currently borrowed books page: each book with who has it and their mobile, due date and the "Returned" button; sorted by due date, nearest first.
- OP-13 "Overdue" label: shown next to books past their due date and not returned (in order details, OP-12, and the borrower's orders); a book becomes overdue from the day after the due date.
- OP-14 Dashboard language switching: same rules as US-18.
- OP-15 Money totals on the reports page: sum of paid orders and sum of unpaid orders in the selected period, by order date.
 
## Corrections and team decisions
Teacher's correction: the course file's basic requirement 4 says the borrower views orders and changes their status; the teacher corrected it: the borrower only views, and only the owner changes statuses (including "Delivered").
 
Left to the team:
- Owner login by email or by mobile (US-03).
- Account separation between borrower and owner (US-03).
- Payment option 1 or 2.
- Second quantity check on "Shipped" (recommended).
- How the dashboard bell count refreshes (US-15).
- Where the favorites button (US-17) and language button (US-18) go.
- Reports page layout and charts (US-19, US-20).
- Adjustable numbers: max borrowing period 30 days (US-10), reminder times and the daily job hour (US-14), top-N in the report (US-19), cover image size limit (OP-10).
- English names in code (must be agreed by everyone if changed).
- Which optional extras to build.
 
## Deliberately out of scope
- No SMS verification code at sign-up.
- No sign-up page for the owner.
- No order cancellation.
- No map for the address (text only).
- No bank card numbers ever.
- No report for the borrower.
- No tracking of individual copies (quantity only).
- A borrower can't order more than one copy of the same book in the same order.
 