<?php
// AnchorFlow - Seed Data Script
// Run via: http://localhost:8000/backend/seed.php

$db_file = __DIR__ . '/database/anchorflow.sqlite';

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ---- 20 Inventory Items ----
    $items = [
        ['Wireless Mouse', 'SKU-WM001', 'Electronics', 45, 799.00],
        ['Mechanical Keyboard', 'SKU-KB002', 'Electronics', 30, 2499.00],
        ['USB-C Hub', 'SKU-UH003', 'Electronics', 3, 1299.00],
        ['27" LED Monitor', 'SKU-MN004', 'Electronics', 12, 14999.00],
        ['Laptop Stand', 'SKU-LS005', 'Accessories', 25, 649.00],
        ['HDMI Cable 2m', 'SKU-HC006', 'Cables', 80, 299.00],
        ['Ethernet Cable 5m', 'SKU-EC007', 'Cables', 60, 199.00],
        ['Webcam HD 1080p', 'SKU-WC008', 'Electronics', 18, 3499.00],
        ['Headphones Bluetooth', 'SKU-HP009', 'Electronics', 4, 4999.00],
        ['USB Flash Drive 64GB', 'SKU-FD010', 'Storage', 100, 499.00],
        ['External HDD 1TB', 'SKU-HD011', 'Storage', 20, 3999.00],
        ['Printer Ink Black', 'SKU-PI012', 'Consumables', 2, 799.00],
        ['A4 Paper Ream', 'SKU-AP013', 'Stationery', 50, 349.00],
        ['Office Chair', 'SKU-OC014', 'Furniture', 8, 8999.00],
        ['Standing Desk', 'SKU-SD015', 'Furniture', 5, 19999.00],
        ['Cable Organizer', 'SKU-CO016', 'Accessories', 35, 249.00],
        ['Surge Protector', 'SKU-SP017', 'Accessories', 22, 899.00],
        ['Laptop Bag 15.6"', 'SKU-LB018', 'Accessories', 15, 1299.00],
        ['Wireless Charger', 'SKU-WCH019', 'Electronics', 40, 1499.00],
        ['Smart UPS 600VA', 'SKU-UPS020', 'Power', 7, 5999.00],
    ];

    $stmt = $db->prepare("INSERT OR IGNORE INTO inventory (name, sku, category, quantity, price) VALUES (?, ?, ?, ?, ?)");
    $itemCount = 0;
    foreach ($items as $item) {
        $stmt->execute($item);
        $itemCount++;
    }

    // ---- 20 Shipments ----
    $statuses = ['Pending', 'Shipped', 'In Transit', 'Delivered', 'Returned'];
    $shipments = [
        ['TRK-20260001', 'Warehouse A, Chennai', 'Client Office, Mumbai', 'Delivered', 850.00],
        ['TRK-20260002', 'Warehouse B, Delhi', 'Retail Store, Bangalore', 'Shipped', 1200.00],
        ['TRK-20260003', 'Warehouse A, Chennai', 'Customer Home, Hyderabad', 'In Transit', 650.00],
        ['TRK-20260004', 'Warehouse C, Kolkata', 'Office, Pune', 'Pending', 400.00],
        ['TRK-20260005', 'Warehouse B, Delhi', 'Client, Jaipur', 'Delivered', 980.00],
        ['TRK-20260006', 'Warehouse A, Chennai', 'Distributor, Ahmedabad', 'Returned', 750.00],
        ['TRK-20260007', 'Warehouse D, Hyderabad', 'Showroom, Chennai', 'Shipped', 1450.00],
        ['TRK-20260008', 'Warehouse B, Delhi', 'Factory, Surat', 'In Transit', 2100.00],
        ['TRK-20260009', 'Warehouse C, Kolkata', 'Retailer, Lucknow', 'Delivered', 560.00],
        ['TRK-20260010', 'Warehouse A, Chennai', 'Client, Coimbatore', 'Pending', 320.00],
        ['TRK-20260011', 'Warehouse B, Delhi', 'Office, Noida', 'Shipped', 870.00],
        ['TRK-20260012', 'Warehouse D, Hyderabad', 'Store, Vizag', 'Delivered', 990.00],
        ['TRK-20260013', 'Warehouse C, Kolkata', 'Client, Bhubaneswar', 'In Transit', 1100.00],
        ['TRK-20260014', 'Warehouse A, Chennai', 'Retailer, Madurai', 'Pending', 430.00],
        ['TRK-20260015', 'Warehouse B, Delhi', 'Distributor, Chandigarh', 'Delivered', 780.00],
        ['TRK-20260016', 'Warehouse D, Hyderabad', 'Client, Warangal', 'Shipped', 610.00],
        ['TRK-20260017', 'Warehouse C, Kolkata', 'Store, Guwahati', 'Returned', 890.00],
        ['TRK-20260018', 'Warehouse A, Chennai', 'Office, Vellore', 'In Transit', 540.00],
        ['TRK-20260019', 'Warehouse B, Delhi', 'Client, Agra', 'Delivered', 1350.00],
        ['TRK-20260020', 'Warehouse D, Hyderabad', 'Retailer, Tirupati', 'Pending', 720.00],
    ];

    $stmt = $db->prepare("INSERT OR IGNORE INTO shipments (tracking_number, origin, destination, status, cost) VALUES (?, ?, ?, ?, ?)");
    $shipCount = 0;
    foreach ($shipments as $s) {
        $stmt->execute($s);
        $shipCount++;
    }

    echo "<html><head><style>body{font-family:sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
    .box{background:rgba(30,41,59,0.9);border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:2rem 3rem;text-align:center;}
    h1{color:#22c55e;} p{color:#94a3b8;margin:0.5rem 0;} a{color:#818cf8;}</style></head><body>
    <div class='box'>
      <h1>✅ Seed Data Loaded!</h1>
      <p>20 Inventory Items inserted.</p>
      <p>20 Shipments inserted.</p>
      <br>
      <a href='http://localhost:8000'>← Go to AnchorFlow</a>
    </div></body></html>";

} catch (PDOException $e) {
    echo "<pre style='color:red;'>Error: " . $e->getMessage() . "</pre>";
}
