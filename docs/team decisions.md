# Book Borrowing App – decisions on the open points
 
Answers to the "left to the team" points of the user stories file (`course/user-stories-v1.0.md`) that affect the database. Stated by Mahmoud on 2026-12-09; to be written into user stories v1.1.
 
- Payment: option 1, cash on delivery only. No payment_method or transaction_number columns.
- Owner login: by mobile number + password. No email column on users.
- Return dates: chosen in the cart but sent and saved only when the order is confirmed. Nothing stored in cart_books.
- Order address: stored in its own table (not as one string on orders).
- Timestamps: added to the tables in the migrations (not drawn in the diagram).
- Optional extras (OP-xx): decided later, added then with new migrations.
- Rule used for extra columns: add a column only if the course spec gives marks for what needs it.
 