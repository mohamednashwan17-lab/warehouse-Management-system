-- AnchorFlow System Core Tables
-- Execute this file to generate the SQLite database schema

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT, 
    username TEXT NOT NULL UNIQUE, 
    email TEXT NOT NULL UNIQUE, 
    password TEXT NOT NULL, 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS inventory (
    id INTEGER PRIMARY KEY AUTOINCREMENT, 
    name TEXT NOT NULL, 
    sku TEXT NOT NULL UNIQUE, 
    category TEXT, 
    quantity INTEGER DEFAULT 0, 
    price REAL DEFAULT 0.0, 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS shipments (
    id INTEGER PRIMARY KEY AUTOINCREMENT, 
    tracking_number TEXT NOT NULL UNIQUE, 
    origin TEXT NOT NULL, 
    destination TEXT NOT NULL, 
    status TEXT DEFAULT 'Pending', 
    cost REAL DEFAULT 0.0, 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
