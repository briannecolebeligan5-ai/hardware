from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Inches

OUT = r'C:\Users\Administrator\Downloads\Kenneth-APPDEV-main 1 1\Kenneth-APPDEV-main\final test case\Lizafe_Hardware_Matched_Test_Cases.docx'

doc = Document()
sec = doc.sections[0]
sec.top_margin = Inches(.55)
sec.bottom_margin = Inches(.55)
sec.left_margin = Inches(.65)
sec.right_margin = Inches(.65)

heading = doc.add_heading('Lizafe Hardware Test Cases', 0)
heading.alignment = WD_ALIGN_PARAGRAPH.CENTER
sub = doc.add_paragraph('Customer and Administrator Modules')
sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
sub = doc.add_paragraph('POS, kitchen, cashier, food options, and other unrelated POS features are excluded.')
sub.alignment = WD_ALIGN_PARAGRAPH.CENTER

cases = [
('TC001','Authentication','Guest','Open the splash and landing pages','Verify that the guest can reach the system entry points.','The application is running.','No active session.','No test data required.',['Open the application.','Verify that the splash page appears.','Verify mouse, keyboard, or touch scrolling cannot reveal the landing page.','Click Get Started.','Verify the landing page entry points.'],'The splash page blocks scrolling, Get Started opens the landing page, and Log In and Create Account are visible.'),
('TC002','Customer Registration','Guest','Register with valid information','Verify customer registration creates an account and delivery address.','The email is unused.','Registration page is open.','Name: Test Customer; email: customer001@example.com; phone: 09171234567; address: 12 Orange Street; city: Quezon City; province: Metro Manila; password: password.',['Enter all required fields.','Enter and confirm the password.','Select Create Account.'],'Registration succeeds, the customer is authenticated, and the saved address is created.'),
('TC003','Customer Registration','Guest','Submit registration with missing fields','Verify required fields are validated.','The email is unused.','Registration page is open.','Phone, address, city, and province left empty.',['Enter name and email.','Leave required address fields empty.','Submit registration.'],'The account is not created and errors are shown for every missing required field.'),
('TC004','Customer Registration','Guest','Submit registration with invalid email','Verify email format validation.','Other required fields are valid.','Registration page is open.','Invalid email: qa.customer@.',['Enter qa.customer@.','Complete the remaining fields.','Submit registration.'],'Registration is blocked and the email field is identified as invalid.'),
('TC005','Customer Login','Customer','Log in with valid customer credentials','Verify a registered customer can log in.','A customer account exists.','Login page is open.','Registered email and password: password.',['Select Customer.','Enter valid email and password.','Select Sign In.'],'The customer is authenticated and the customer area opens.'),
('TC006','Customer Login','Guest','Log in with incorrect password','Verify incorrect credentials are rejected.','The email is registered.','Login page is open.','Valid email and wrong password.',['Select Customer.','Enter credentials.','Submit Sign In.'],'"Incorrect Username or Password" is shown and no session starts.'),
('TC007','Customer Login','Guest','Log in with an unregistered email','Verify unregistered accounts are rejected.','The email is absent.','Login page is open.','missing@example.com / password.',['Enter the unregistered email and password.','Submit Sign In.'],'"You don\'t have account" is shown and no session starts.'),
('TC008','Customer Login','Guest','Submit empty login fields','Verify empty credentials are blocked.','Login page is open.','Login page is open.','Email and password empty.',['Leave both fields empty.','Submit Sign In.'],'"Please fill in all fields" is shown and login is blocked.'),
('TC009','Customer Profile','Customer','View and edit profile','Verify profile changes are saved.','Customer is authenticated.','Profile page is open.','Updated name and email.',['Open Profile.','Change name or email.','Save changes.','Open Profile again.'],'The saved values are displayed after the update.'),
('TC010','Customer Profile','Customer','Manage saved addresses','Verify address add, edit, and remove controls.','Customer is authenticated.','Profile page is open.','Address: 12 Orange Street, Quezon City, Metro Manila 1100.',['Add an address.','Edit the address.','Set a default address.','Remove an address.'],'Valid address operations succeed and the address book updates.'),
('TC011','Product Browsing','Customer','Browse active products','Verify product cards contain system data.','The database contains active products.','Shop page is open.','Any active product.',['Open Shop.','Review product cards.'],'Name, category, price, and stock are displayed.'),
('TC012','Product Browsing','Customer','Search by name or SKU','Verify search filters the catalog.','Matching product exists.','Shop page is open.','Search term: cement or BUILD-001.',['Enter the search term.','Submit Search.'],'Only matching products are displayed.'),
('TC013','Product Browsing','Customer','Search with no match','Verify unmatched search behavior.','No product matches.','Shop page is open.','Search term: zzzzz.',['Enter zzzzz.','Submit Search.'],'No matching product cards appear and an empty state is shown.'),
('TC014','Product Browsing','Customer','Filter by category','Verify category chips filter products.','Category data exists.','Shop page is open.','Category: Fasteners.',['Select Fasteners.','Review cards.','Select All.'],'Only Fasteners are shown, and All restores the complete catalog.'),
('TC015','Product Browsing','Customer','Open product details','Verify product details are available.','An active product exists.','Shop page is open.','Any product.',['Select View product details.'],'Name, category, description, price, and stock are shown.'),
('TC016','Shopping Cart','Customer','Add an available product','Verify cart quantity and count increase.','The product has stock.','Shop page is open.','Quantity: 1.',['Choose quantity.','Add to cart.','Open Cart.'],'The product appears in Cart and the count and total update.'),
('TC017','Shopping Cart','Customer','Update cart quantity','Verify quantity changes update totals.','Cart contains a product.','Cart is open.','Change quantity from 1 to 2.',['Increase quantity.','Review line and total.'],'Quantity and total are recalculated.'),
('TC018','Shopping Cart','Customer','Remove cart quantity','Verify removing the last quantity removes the item.','Cart contains one item.','Cart is open.','Quantity: 1.',['Decrease quantity to zero.'],'The item is removed and cart totals update.'),
('TC019','Shopping Cart','Customer','View empty cart','Verify empty-cart feedback.','Cart is empty.','Cart is open.','No items.',['Open Cart.'],'An empty-cart state is shown with a link to Shop.'),
('TC020','Shopping Cart','Customer','Prevent quantity above stock','Verify stock limits are enforced.','Product stock is less than attempted quantity.','Shop or Cart is open.','Quantity above stock.',['Attempt to increase above stock.'],'The quantity cannot exceed stock.'),
('TC021','Checkout','Customer','Place pickup order','Verify pickup checkout.','Customer is authenticated and cart has stock.','Cart is open.','Pickup; phone: 09171234567.',['Choose Pickup.','Enter contact number.','Place order.'],'The order is saved as Pending, stock is reduced, and Cart is cleared.'),
('TC022','Checkout','Customer','Place delivery order','Verify delivery checkout.','A saved address exists.','Cart is open.','Delivery and one saved address.',['Choose Delivery.','Select address.','Place order.'],'The order is saved with address and phone, stock is reduced, and Cart is cleared.'),
('TC023','Checkout','Customer','Checkout without pickup phone','Verify pickup contact is required.','Cart contains items.','Cart is open.','Pickup phone empty.',['Choose Pickup.','Leave phone empty.','Place order.'],'Checkout is blocked and phone error is shown.'),
('TC024','Checkout','Customer','Checkout without delivery address','Verify delivery address is required.','Cart contains items.','Cart is open.','No address selected.',['Choose Delivery.','Do not select address.','Place order.'],'Checkout is blocked and address error is shown.'),
('TC025','Checkout','Customer','Cannot use another customer address','Verify address ownership.','Two accounts exist.','Customer A is signed in.','Customer B address ID.',['Submit Customer B address ID.'],'The request is rejected and no order or stock change occurs.'),
('TC026','Checkout','Customer','Cannot exceed stock at checkout','Verify server-side stock validation.','Cart quantity exceeds stock.','Customer is signed in.','Quantity above stock.',['Place order.'],'Checkout is rejected and no order or stock change occurs.'),
('TC027','Customer Orders','Customer','View order history','Verify only personal orders are shown.','Customer has an order.','Customer is signed in.','No test data required.',['Open My Orders.'],'Only the customer own orders are shown.'),
('TC028','Customer Orders','Customer','Open order details','Verify order details are complete.','An order exists.','My Orders is open.','One order.',['Select an order.'],'Items, quantity, total, fulfillment, address or pickup, phone, and status are shown.'),
('TC029','Customer Orders','Customer','Verify order isolation','Verify another customer cannot view the order.','Two accounts exist.','Customer A is signed in.','Customer B order URL or ID.',['Try to open Customer B order.'],'The order is denied or not found and no Customer B data is disclosed.'),
('TC030','Customer Orders','Customer','Verify order statuses','Verify status labels.','Test orders exist.','My Orders is open.','Pending, Approved, Completed, Cancelled.',['Review all order statuses.'],'Only the implemented status names are displayed.'),
('TC031','Customer Logout','Customer','Cancel logout','Verify cancel keeps session active.','Customer is authenticated.','Profile or customer area is open.','No test data required.',['Select Log out.','Cancel the confirmation.'],'Session remains active.'),
('TC032','Customer Logout','Customer','Confirm logout','Verify logout ends session.','Customer is authenticated.','Profile or customer area is open.','No test data required.',['Select Log out.','Confirm.'],'Session ends and protected pages require login.'),
('TC033','Admin Login','Administrator','Log in as administrator','Verify authorized Admin login.','Admin account exists.','Login page is open.','admin@gmail.com / password.',['Select Administrator.','Enter credentials.','Sign in.'],'The Admin dashboard opens.'),
('TC034','Admin Login','Guest','Reject invalid Admin password','Verify invalid Admin credentials are blocked.','Admin account exists.','Login page is open.','admin@gmail.com / wrong-password.',['Select Administrator.','Submit invalid credentials.'],'Login is rejected and no Admin session starts.'),
('TC035','Admin Security','Customer','Block Customer access to Admin','Verify role restrictions.','Customer is authenticated.','Customer session is active.','/admin and protected Admin URLs.',['Open /admin.','Open /admin/orders.','Open /admin/products.','Open /admin/customers.'],'Protected routes are denied or redirected and no Admin data is shown.'),
('TC036','Admin Security','Guest','Block unauthenticated Admin access','Verify login is required.','No active session.','Browser address bar is available.','/admin URLs.',['Open protected Admin URLs.'],'Each route redirects to login.'),
('TC037','Admin Dashboard','Administrator','View dashboard statistics','Verify dashboard metrics display.','Orders and products exist.','Admin dashboard is open.','No test data required.',['Review revenue.','Review pending orders.','Review completed sales.','Review category sales.','Review monthly growth.','Review low-stock list.'],'All dashboard sections display current system data.'),
('TC038','Admin Orders','Administrator','View incoming orders','Verify order list details.','At least one order exists.','Admin Orders is open.','No test data required.',['Open Orders.','Review order cards.'],'Order number, customer, date, status, fulfillment, items, and total are shown.'),
('TC039','Admin Orders','Administrator','Filter orders by status','Verify status filters.','Orders exist in multiple statuses.','Admin Orders is open.','Pending, Approved, Completed, Cancelled.',['Select each status and Apply.'],'Only matching statuses are listed.'),
('TC040','Admin Orders','Administrator','Search orders','Verify order search.','Matching customer or order exists.','Admin Orders is open.','Customer name or order number.',['Enter matching search.','Apply filters.'],'Matching records are shown.'),
('TC041','Admin Orders','Administrator','Open order details','Verify selected order details.','An order exists.','Admin Orders is open.','One order.',['Open order details.'],'Customer, items, address, phone, fulfillment, and total are shown.'),
('TC042','Admin Orders','Administrator','Approve pending order','Verify Pending changes to Approved.','A Pending order exists.','Admin Orders is open.','Status: Approved.',['Select Approved.','Save status.'],'The status is saved and customer history shows Approved.'),
('TC043','Admin Orders','Administrator','Complete approved order','Verify Approved changes to Completed.','An Approved order exists.','Admin Orders is open.','Status: Completed.',['Select Completed.','Save status.'],'The status is saved as Completed.'),
('TC044','Admin Orders','Administrator','Cancel pending order','Verify cancellation restores stock once.','Pending order quantity is 2.','Admin Orders is open.','Status: Cancelled.',['Select Cancelled.','Save status.'],'The order is Cancelled and stock is restored by the ordered quantity.'),
('TC045','Admin Orders','Administrator','Prevent reopening cancelled order','Verify cancelled status is terminal.','A Cancelled order exists.','Admin Orders is open.','Attempt Approved or Completed.',['Attempt to change status.'],'The update is rejected and stock is not changed twice.'),
('TC046','Admin Inventory','Administrator','View inventory','Verify inventory records are shown.','Products exist.','Admin Inventory is open.','No test data required.',['Open Inventory.','Review records.'],'Name, SKU, category, price, stock, and threshold are available.'),
('TC047','Admin Inventory','Administrator','Search inventory','Verify inventory search.','Matching product exists.','Admin Inventory is open.','Product name or SKU.',['Enter search.'],'Only matching inventory items are shown.'),
('TC048','Admin Inventory','Administrator','Add inventory item','Verify valid item creation.','Admin is authenticated.','Inventory page is open.','Unique SKU, name, category, price, stock, threshold.',['Select Add Hardware Item.','Enter valid values.','Save.'],'The item is created and an audit record is added.'),
('TC049','Admin Inventory','Administrator','Reject invalid inventory item','Verify invalid fields are blocked.','Admin is authenticated.','Add item form is open.','Missing name or invalid price/stock.',['Enter invalid values.','Save.'],'No item is created and validation errors are displayed.'),
('TC050','Admin Inventory','Administrator','Edit inventory item','Verify item updates.','Existing product exists.','Inventory page is open.','Updated price and stock.',['Open Edit.','Change values.','Save.'],'Updated values are displayed and an audit record is created.'),
('TC051','Admin Inventory','Administrator','Cancel inventory delete','Verify cancel preserves item.','Existing product exists.','Inventory page is open.','One test item.',['Select Delete.','Cancel Confirm Delete.'],'The item remains in inventory.'),
('TC052','Admin Inventory','Administrator','Delete inventory item','Verify deletion and historical preservation.','Test item exists.','Inventory page is open.','One test item.',['Select Delete.','Confirm Confirm Delete.'],'The product is removed but historical order item names remain.'),
('TC053','Admin Inventory','Administrator','Verify low-stock filters','Verify inventory stock classification.','Low and out-of-stock items exist.','Inventory page is open.','Low-stock and zero-stock test items.',['Select All.','Select Low.','Select Out.'],'Low includes stock at or below threshold and Out shows zero stock.'),
('TC054','Admin Customers','Administrator','View customer database','Verify totals and customer list.','Customer accounts exist.','Customer Database is open.','No test data required.',['Open Customers.'],'Total customers, new customers, and registered customer list are shown.'),
('TC055','Admin Customers','Administrator','Search customer database','Verify customer search.','Matching customer exists.','Customer Database is open.','Customer name or email.',['Enter search.'],'Matching customer records are shown.'),
('TC056','Admin Customers','Administrator','Open customer details','Verify customer details.','Customer has an order.','Customer Database is open.','One customer.',['Select customer.'],'Name, email, phone, addresses, orders, total spent, and last order are shown.'),
('TC057','Admin Logout','Administrator','Cancel logout','Verify cancel keeps Admin session.','Admin is authenticated.','Any Admin page is open.','No test data required.',['Select Log out.','Cancel.'],'Admin remains authenticated.'),
('TC058','Admin Logout','Administrator','Confirm logout','Verify logout ends Admin session.','Admin is authenticated.','Any Admin page is open.','No test data required.',['Select Log out.','Confirm.'],'The session ends and Admin routes require login.'),
('TC059','Audit Trail','Administrator','Verify inventory audit records','Verify add, edit, and delete actions create records.','Audit records are available.','Database or approved method is available.','Create, edit, and delete test item.',['Add item.','Edit item.','Delete item.','Review audit records.'],'product.created, product.updated, and product.deleted records exist.'),
('TC060','Mobile Compatibility','Tester','Check phone layout','Verify core pages remain usable on a narrow screen.','A phone or narrow viewport is available.','System is running.','Width around 375 pixels.',['Open landing.','Open login and shop.','Open cart and orders.','Open Admin pages.'],'Core pages remain readable, usable, and without sideways scrolling.'),
('TC061','Browser Compatibility','Tester','Check Chrome and Edge','Verify basic navigation works.','Chrome and Edge are available.','System is running.','Current browser versions.',['Open login and shop in Chrome.','Open cart and Admin dashboard in Edge.'],'Basic navigation works in both browsers without blocking errors.'),
]

for test_id, module, role, title, purpose, assumptions, pre, data, steps, expected in cases:
    doc.add_paragraph(f'Test Case ID:\n{test_id}')
    doc.add_paragraph('Test Engineer:\n')
    doc.add_paragraph(f'Product Module:\n{module}')
    doc.add_paragraph('Testing Date:\n')
    doc.add_paragraph('Product Version:\nLizafe Hardware v1')
    doc.add_paragraph('Testing Cycle:\n1')
    doc.add_paragraph('Status:\n')
    doc.add_paragraph(f'Role:\n{role}')
    doc.add_paragraph(f'Test Case Title:\n{title}')
    doc.add_paragraph(f'Purpose:\n{purpose}')
    doc.add_paragraph(f'Assumptions:\n{assumptions}')
    doc.add_paragraph(f'Pre-Conditions:\n{pre}')
    doc.add_paragraph(f'Test Data:\n{data}')
    doc.add_paragraph('Steps to Reproduce:')
    for i, step in enumerate(steps, 1):
        doc.add_paragraph(f'{i}. {step}')
    doc.add_paragraph(f'Expected Results:\n{expected}')
    doc.add_paragraph('Actual Outcome:\n')
    doc.add_paragraph('Post Conditions:\n')
    doc.add_paragraph('')

doc.save(OUT)
print(OUT)
