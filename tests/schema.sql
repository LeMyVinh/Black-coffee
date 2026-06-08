-- Test database schema.
--
-- If you are not using CakePHP migrations you can put
-- your application's schema in this file and use it in tests.

CREATE TABLE users (
  user_id INTEGER PRIMARY KEY AUTOINCREMENT,
  username VARCHAR(50),
  password VARCHAR(255),
  role VARCHAR(20),
  created_at DATETIME
);

-- Customer-facing home page dependencies used by PagesControllerTest.
CREATE TABLE products (
  product_id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100),
  category VARCHAR(100),
  price DECIMAL(10,2),
  description TEXT,
  image VARCHAR(255),
  is_available BOOLEAN DEFAULT 1 NOT NULL
);

CREATE TABLE customers (
  customer_id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(100),
  phone VARCHAR(20),
  image VARCHAR(255),
  created_at DATETIME
);

CREATE TABLE reviews (
  review_id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER,
  content TEXT,
  rating INTEGER,
  created_at DATETIME,
  is_visible BOOLEAN DEFAULT 1 NOT NULL
);
