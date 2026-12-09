# PhoneFlip

PhoneFlip is a local desk application for tracking phone and other-product inventory, purchases, reservations, sales, trade-ins, expenses, warranties, reports, and cash movements.

It runs in a web browser with XAMPP and stores its records as TXT files in the `data` folder. No separate database server is required.

## 1. What You Need

Before using PhoneFlip, make sure you have:

- Windows or another system that can run XAMPP
- Apache and PHP enabled through XAMPP
- A modern web browser such as Chrome, Edge, or Firefox
- The PhoneFlip folder inside XAMPP's `htdocs` folder

The application folder is normally:

```text
C:\xampp\htdocs\PhoneFlip
```

## 2. Starting the Application

1. Open the XAMPP Control Panel.
2. Start **Apache**.
3. Open this address in your browser:

```text
http://localhost/PhoneFlip/
```

Keep Apache running while using PhoneFlip.

## 3. Logging In

Use the account shown in Settings or the existing account listed in `data/users.txt`.

For a new installation, the login username is typically `admin`. The password depends on the setup used for that installation. If you do not know the password, ask the person who installed or configured PhoneFlip.

After logging in:

1. Open **Settings**.
2. Open **Account & Login Credentials**.
3. Enter the current password.
4. Change the username or password if needed.
5. Select **Update**.

### Accounts and Password Recovery

New accounts use a unique username and password. Account records are stored separately under `data/accounts/`; the existing account keeps its current data files.

If an account owner forgets their password, they can request a reset from the sign-in page. The desk owner can set a new password for that account from **Settings**. This local workflow does not use email delivery or verification codes.

## 4. Main Screen

The left navigation is divided into four areas.

### Overview

- **Dashboard**: A summary of inventory, invested capital, floating reservations, realized profit, pending settlements, and other products.
- **Inventory**: The complete stock list, including phones and non-phone products.

### Operations

- **Transactions**: The ledger of purchases, sales, reservations, trade-ins, refunds, forfeited deposits, and convenience fees.
- **Purchases**: Register units or products bought for the business.
- **Sales**: Complete a direct sale or create a reservation.
- **Reservations**: Manage active reservations independently.
- **Trade-ins**: Give an inventory item in exchange for a phone or another product.
- **Warranty**: Review personal warranty claims and authorized device warranties.
- **Expenses**: Record business costs that are not automatically tied to another transaction.

### Intelligence

- **Price Tracker**: Review device aging and request price changes.
- **Analytics**: View profit, sales, purchases, expenses, and inventory patterns.
- **Reports**: Generate monthly statements and downloadable CSV reports.

### System

- **Settings**: Configure the business, account, catalogs, templates, and backups.

## 5. Initial Settings

Before recording business activity, open **Settings** and review:

- Business name
- Currency code and symbol
- Default target return on investment
- Inventory aging warning and critical days
- Items shown per page
- Automatic backup behavior

You can also maintain:

- **Brands**: The manufacturers or categories used in the forms.
- **Phone Model Catalog**: Standard model names.
- **Phone Variant Templates**: RAM and storage combinations that can quickly fill purchase forms.

## 6. Recording a Purchase

Open **Purchases** and complete the purchase form.

A typical purchase record includes:

- Purchase date
- Seller name and contact
- Brand and model
- Initial stock status
- RAM and storage
- Color
- IMEI or serial number when applicable
- Battery health and cycles
- Condition
- Defects
- Included accessories
- Purchase price
- Target asking price
- Minimum floor price
- Device real warranty type and expiry
- Optional intake or repair expense
- Payment method and reference
- Photos and notes

Selecting a saved template can fill common brand, model, RAM, and storage values.

### Device Real Warranty

This warranty belongs to the phone and can be handled by an authorized repair or service provider. It is informational and does not automatically create a refund or swap right from PhoneFlip.

Examples include Apple Limited Warranty or an official brand warranty.

### Intake Expenses

Intake expenses are optional.

Enable **Attach Intake Expense** only if the phone or product has an added purchase cost. Choose whether the expense:

- Adds to the cost basis; or
- Is recorded as an operating expense

## 7. Inventory

Open **Inventory** to see all available, reserved, repair, and sold items.

Inventory tabs separate:

- All Items
- Phones
- Other Products
- Available
- Reserved
- In Repair
- Sold

A phone or product row shows:

- Model or product name
- Cost basis
- Asking and minimum price
- Estimated profit
- Status
- Age in inventory
- Condition
- IMEI or serial information where applicable

Open a unit by selecting its name to view photos, price history, warranty information, defects, inclusions, and the Edit Unit controls.

### Editing an Unit

Use **Edit Unit** to update details such as:

- Brand or product name
- Status
- RAM and storage for phones
- Color
- IMEI or serial number
- Battery health and cycles
- Condition
- Defects
- Accessories
- Purchase date and cost
- Asking and minimum prices
- Device real warranty type and expiry
- Notes

Do not use phone-only fields for generic products such as watches or accessories.

## 8. Recording a Sale

Open **Sales** and select **Record Phone Sale** or use **Sell This Unit** from a phone detail page.

Only available inventory items are shown in the regular sale form.

Enter:

- Unit
- Sale date
- Buyer name and contact
- Final selling price
- Selling or delivery expense
- Payment method
- Optional payment reference
- Sale notes
- Personal warranty period in days

### Personal Warranty

Personal warranty is the shop-backed return, refund, or swap period agreed with the buyer.

Set it during sale completion.

- `0` means no shop-backed personal warranty.
- A number such as `7` creates 7 days of shop coverage from the sale date.

This is separate from the phone's real manufacturer or authorized-service warranty.

Before the sale is finalized, PhoneFlip confirms the selected personal warranty period and warns that the unit will be marked Sold.

## 9. Reservations

Open **Reservations** to process units that are reserved but not sold yet.

A reservation shows:

- Buyer
- Reserved unit
- Deadline or countdown
- Agreed price
- Paid deposit
- Remaining balance
- Cost basis
- Potential profit

### Creating a Reservation

In **Sales**, choose **Reserve with Downpayment**.

Enter:

- Buyer details
- Agreed selling price
- Downpayment
- Pickup date
- Reservation deadline
- Payment method and reference

When created, the unit becomes Reserved and leaves the available sale list.

### Processing a Reservation

From **Reservations**, you can:

- Add another downpayment
- Change to another available unit
- Charge an optional convenience fee
- Complete the full sale
- Refund the deposit and release the unit
- Forfeit the deposit and release the unit

To complete the sale, enter the final agreed price and personal warranty period. The existing deposit is credited, only the remaining balance is collected as a new sale payment, and the unit becomes Sold.

### Replacing a Reserved Unit

If the buyer changes their mind about the specific unit:

1. Open the reservation.
2. Choose **Change Reserved Unit**.
3. Select another available unit.
4. Enter a convenience fee if applicable.
5. Confirm.

The old unit becomes Available and the reservation continues on the replacement unit.

### Reservation Deadline

A deadline is the date after which the reservation expires.

When an overdue reservation is encountered by the application:

- The unit becomes Available.
- The reservation is closed.
- A paid deposit is recorded as forfeited income.
- A reservation with no deposit simply expires.

Expired and forfeited amounts appear in Transactions and Reports. The application processes overdue reservations while the user is active; server automation is needed for exact expiry at midnight with no app request.

## 10. Trade-ins and Swaps

Open **Trade-ins** to record a straight swap, a swap with cash, or a purchase of an incoming item.

### How the Cash Difference Works

The form compares:

- Agreed value of your outgoing item
- Agreed values of all incoming items

If the outgoing value is higher:

- The customer pays you the difference.

If the incoming value is higher:

- You pay the customer the difference.

If the values are equal:

- It is an even swap.

### Incoming Items

You can add multiple incoming items. Each can be:

- A phone
- An Apple Watch or another product
- A record-only item

For phones, enter brand and model, storage, color, IMEI, battery, condition, trade value, and resale asking price.

For other products, enter the product name, color, condition, trade value, resale asking price, defects, inclusions, and inventory preference.

Generic items are added to Other Products inventory by default.

Choose **Trade record only** only when the item should remain as deal history but does not need to be held for resale in inventory.

### Incoming Profit

The calculator compares the incoming resale asking price with the agreed trade value.

This is a projected or expected profit only. It becomes realized after the item is sold and the sale is recorded.

## 11. Selling a Trade-in Item

Trade-in items may be sold through **Sales**.

1. Open **Sales**.
2. Select the received phone or Other Product from the available inventory list.
3. Enter the agreed sale price.
4. Set the personal warranty period if applicable.
5. Complete the sale.

In Inventory:

- Use the **Phones** tab for received phones.
- Use the **Other Products** tab for watches, accessories, and other trade-in items.

The received item's cost basis remains the agreed trade value.

## 12. Warranty Service

Open **Warranty**.

The page separates coverage into two types.

### Personal Warranty Claims

This is the shop-backed coverage selected when completing a sale.

For an active personal warranty, you can:

- Process a full refund
- Process a partial refund with a deduction
- Swap the unit to another available phone

Full and partial refunds update the original sale record. The returned unit becomes Available again.

For a swap:

- Select a replacement unit.
- Enter the replacement value.
- Set the new personal warranty period.
- Record the cash top-up or refund if values differ.

### Device Real Warranty

This is manufacturer or authorized-provider coverage.

The Warranty page lists this coverage for reference. A manufacturer warranty does not itself create a shop refund or swap. The owner must use the authorized provider for those services.

## 13. Transactions

**Transactions** is the main ledger for all movements.

Use filters to review:

- Purchases
- Sales
- Reservations
- Trade-ins
- Forfeited deposits
- Convenience fees

A transaction can show:

- Date and reference ID
- Buyer or seller
- Related inventory item
- Total value
- Realized profit
- Payment status
- Balance due
- Payment method

Outstanding balances can be settled through **Settle**.

## 14. Expenses

Open **Expenses** for costs that are not part of an inventory purchase or sale workflow.

Record:

- Date
- Title
- Category
- Amount
- Optional linked unit
- Optional receipt
- Notes
- Whether the expense is capitalized or overhead

Capitalized expenses may increase a unit's cost basis. Overhead expenses affect operating reports.

## 15. Price Tracker

**Price Tracker** highlights active inventory and aging stock.

Use it to review:

- Time in stock
- Asking price
- Minimum price
- Cost basis
- Expected profit
- Aging warning and critical periods

Use **Adjust Price** when changing an asking or minimum price. The reason is saved in price history.

## 16. Dashboard and Analytics

The **Dashboard** gives a quick overview of:

- Active and reserved inventory
- Invested capital
- Estimated inventory value
- Floating reservations
- Held and due reservation cash
- Potential reservation profit
- Other Product stock and projected profit
- Realized profit
- Pending settlements
- Cash flow
- Recent inventory and transactions

Values marked **potential**, **floating**, or **unrealized** are not yet realized sales profit.

**Analytics** shows longer-term trends and comparisons, including:

- Monthly profit
- Purchases versus sales
- Profit by brand and model
- Expense categories
- Inventory distribution

## 17. Monthly Reports

Open **Reports** and select a statement month.

A monthly statement separates:

- Realized sales and trade-in revenue
- Cost of units sold
- Direct selling expenses
- Realized deal profit
- Operating and overhead expenses
- Net operating income
- Cash inflows and outflows
- Floating reservations
- Unresolved trade-in resale upside
- Other Product cost and upside

Use **Print / Export PDF** for a printable copy.

CSV options include:

- Inventory
- Month deals
- Month expenses
- All months P&L
- Active reservation pipeline

Potential profit and pipeline values are not sales revenue until the deal is completed.

## 18. Backups

Open **Settings** and use **Backup & Disaster Recovery**.

### Saving a Backup

- **Save Snapshot to Server** creates a full snapshot in `backups`.
- **Download Backup File** creates a backup file that can be stored outside the application.

### Restoring a Backup

You can:

- Select a saved server snapshot
- Upload a previously downloaded backup file

Restoring replaces current records. Before restoration, the application creates safety snapshots of the current data.

Only restore an authentic PhoneFlip backup file.

## 19. Data Storage

PhoneFlip stores the application records in `data` TXT files.

Examples include:

- Inventory
- Transactions
- Payments
- Expenses
- Brands
- Phone models
- Variant templates
- Warranty claims
- Login users
- Settings

Photos are stored in `uploads/phones`, and receipts or other uploaded files are stored in `uploads/receipts`.

Do not manually edit data files unless you are restoring or repairing a backup with technical assistance.

## 20. Common Workflows

### Buy a Phone

Purchases -> Enter seller and unit details -> Add purchase price and asking price -> Save.

### Reserve a Phone

Sales -> Select Available unit -> Choose Reserve with Downpayment -> Enter deposit and deadline -> Save.

### Pay an Existing Reservation

Reservations -> Add Downpayment -> Enter amount and method -> Save.

### Complete a Reservation

Reservations -> Proceed to Full Payment -> Enter final sale price and personal warranty days -> Confirm.

### Cancel a Reservation

Reservations -> Cancel Reservation -> Choose Refund or No Refund -> Enter reason -> Confirm.

### Execute a Trade-in

Trade-ins -> Select outgoing item -> Enter outgoing agreed value -> Add incoming phone or product -> Enter trade and resale values -> Confirm.

### Sell a Received Product

Sales -> Select available Other Product -> Enter sale details and personal warranty -> Complete.

### Process a Personal Warranty Return

Warranty -> Select active personal warranty -> Enter refund mode, deduction, date, method, and reason -> Process.

### Process a Personal Warranty Swap

Warranty -> Select replacement unit -> Enter replacement value and personal warranty days -> Complete Swap.

## 21. Logout

Select the sign-out button in the lower-left sidebar.

PhoneFlip asks for confirmation. Select **Yes, Logout** to end the session and return to the login screen.

## 22. Troubleshooting

### The login page keeps appearing

- Confirm Apache is running.
- Confirm you opened the correct XAMPP address.
- Confirm the session data folder is writable.
- Clear browser cookies for `localhost` and try again.

### Apache does not open PhoneFlip

- Confirm the PhoneFlip folder is inside `C:\xampp\htdocs`.
- Confirm Apache is running.
- Try `http://localhost/PhoneFlip/index.php`.

### Changes do not save

- Confirm the `data`, `backups`, and `uploads` folders are writable.
- Confirm the browser is not blocking form submission.
- Create a full backup before troubleshooting further.

### A reservation unit is still reserved after the deadline

- Open the Reservations page or another authenticated page.
- The application checks overdue reservations while processing an active request.
- If exact unattended expiry is required, a server schedule or background task will need to be configured.

### A warranty sale is missing

Check that:

- The sale exists in Transactions.
- The unit is currently linked to that sale.
- A personal warranty period was entered or was already saved on the sale.
- The personal warranty has not expired.

### A returned unit is not available

Refresh Inventory. A completed full or partial refund or unit swap should return the original unit to Available unless the transaction failed.

### A download or restore action fails

- Confirm `backups` exists and is writable.
- Use only a valid PhoneFlip backup file.
- Confirm `settings_action.php` and the backup files are complete.

## 23. Safe Operating Habits

- Create a backup before bulk changes or restores.
- Download backups outside the app regularly.
- Use separate records for refunds and swaps rather than deleting old transactions.
- Keep personal warranty periods conservative and clear to buyers.
- Confirm reservation deadlines in writing.
- Record all cash movements through the application.
- Review Dashboard and Reports at least at the end of each selling day.

## 24. Quick Start Checklist

1. Start Apache.
2. Open the PhoneFlip address.
3. Log in and change the account credentials.
4. Configure business and currency settings.
5. Add brands and phone templates.
6. Record purchases.
7. Update asking and minimum prices.
8. Create reservations or direct sales.
9. Record trade-ins and related cash differences.
10. Log expenses and settlement payments.
11. Review Dashboard and Reports.
12. Create a full backup regularly.
