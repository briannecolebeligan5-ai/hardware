from docx import Document
from docx.shared import Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH

output = r'C:\Users\Administrator\Downloads\Kenneth-APPDEV-main 1 1\Kenneth-APPDEV-main\TC-076_FULL_SYSTEM_END_TO_END_TEST.docx'
document = Document()
section = document.sections[0]
section.top_margin = Inches(0.55)
section.bottom_margin = Inches(0.55)
section.left_margin = Inches(0.65)
section.right_margin = Inches(0.65)

heading = document.add_heading('Lizafe Hardware - Full System End-to-End Test Case', 0)
heading.alignment = WD_ALIGN_PARAGRAPH.CENTER
centered = document.add_paragraph('Test Case ID: TC-076')
centered.alignment = WD_ALIGN_PARAGRAPH.CENTER

document.add_paragraph('Product Module: Complete System / End-to-End')
document.add_paragraph('Test Case Title: Verify the complete customer and administrator happy-path workflow')
document.add_paragraph('Purpose: To verify registration, login, shopping, cart, checkout, order tracking, inventory management, customer database, role security, logout, and status reporting.')

document.add_heading('Pre-Conditions', 1)
for value in [
    'Application is running with a migrated SQLite database and product catalog.',
    'Administrator account: admin@gmail.com / password.',
    'Use a new customer email and at least one product with stock greater than zero.',
]:
    document.add_paragraph(value)

document.add_heading('Test Data', 1)
table = document.add_table(rows=1, cols=2)
table.style = 'Table Grid'
table.rows[0].cells[0].text = 'Field'
table.rows[0].cells[1].text = 'Value'
values = [
    ('Customer name', 'Test Customer'),
    ('Customer email', 'customer.tc076@example.com'),
    ('Contact number', '09171234567'),
    ('Address', '12 Orange Street, Quezon City, Metro Manila 1100'),
    ('Customer password', 'password'),
    ('Admin email', 'admin@gmail.com'),
    ('Admin password', 'password'),
]
for field, value in values:
    row = table.add_row().cells
    row[0].text = field
    row[1].text = value

document.add_heading('Steps to Reproduce', 1)
steps = [
    'Open the application and verify the splash page.',
    'Click Get Started and verify the landing page entry points.',
    'Register a new customer with all required fields.',
    'Verify successful registration and customer access.',
    'Open Shop, search for a test product, and open product details.',
    'Verify the product name, category, price, and stock.',
    'Add quantity to the cart and verify the cart count and total.',
    'Update the cart quantity and verify the displayed total.',
    'Choose Delivery, provide a valid saved address, and place the order.',
    'Verify the order is saved, stock is reduced, and the customer sees it as Pending.',
    'Open My Orders and open the new order details.',
    'Log out, cancel once, then confirm logout and verify restricted access ends.',
    'Log in through the Administrator role using admin@gmail.com and password.',
    'Open Dashboard and verify revenue, pending orders, completed sales, category sales, monthly growth, and low-stock list.',
    'Open Order Management and locate the new order.',
    'Change Pending to Approved and verify the order status.',
    'Change Approved to Completed and verify the order status.',
    'Open Inventory, search for the test product, and verify item details.',
    'Add a test hardware item with a unique SKU, category, price, stock, and low-stock threshold.',
    'Edit the test item and verify the updated values.',
    'Delete the test item, confirm deletion, and verify it is removed.',
    'Open Customer Database and search for the test customer.',
    'Open customer details and verify orders and total spending.',
    'Log out and attempt to open /admin while logged out.',
    'Verify that the customer account is denied access to /admin.',
]
for index, step in enumerate(steps, 1):
    document.add_paragraph(f'{index}. {step}', style='List Number')

document.add_heading('Expected Results', 1)
expected = [
    'All customer and Administrator screens load without server or validation errors.',
    'The customer can register, log in, shop, cart, and checkout successfully.',
    'The order is created once as Pending and inventory stock is reduced once.',
    'The Admin can view and update the order through Pending, Approved, Completed, and Cancelled.',
    'Inventory CRUD actions save valid data and preserve historical order items.',
    'Customer Database shows accurate customer totals and record details.',
    'Unauthenticated users and customer accounts cannot access Admin routes.',
    'Logout confirmation works and ended sessions cannot access restricted pages.',
]
for value in expected:
    document.add_paragraph(value, style='List Bullet')

document.add_heading('Post Conditions', 1)
document.add_paragraph('Record screenshots and mark each step Pass or Fail. Restore test stock or reset test data after execution.')

document.save(output)
print(output)
