CREATE DATABASE pcbuilders;

USE pcbuilders;

CREATE TABLE category (
  category_id VARCHAR(15) NOT NULL,
  name VARCHAR(50) NOT NULL,
  CONSTRAINT pk_category PRIMARY KEY (category_id),
  UNIQUE (name),
  CHECK (category_id <> ''),
  CHECK (name <> '')
);

CREATE TABLE socket (
  socket_id VARCHAR(15) NOT NULL,
  name VARCHAR(50) NOT NULL,
  CONSTRAINT pk_socket PRIMARY KEY (socket_id),
  UNIQUE (name),
  CHECK (socket_id <> ''),
  CHECK (name <> '')
);

CREATE TABLE memorytype (
  memory_type_id VARCHAR(15) NOT NULL,
  name VARCHAR(50) NOT NULL,
  CONSTRAINT pk_memorytype PRIMARY KEY (memory_type_id),
  UNIQUE (name),
  CHECK (memory_type_id <> ''),
  CHECK (name <> '')
);

CREATE TABLE component (
  component_id VARCHAR(15) NOT NULL,
  category_id VARCHAR(15) NOT NULL,
  socket_id VARCHAR(15) DEFAULT NULL,
  memory_type_id VARCHAR(15) DEFAULT NULL,
  sku VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  unit_price DECIMAL(10, 2) NOT NULL,
  active BOOLEAN NOT NULL DEFAULT 1,
  CONSTRAINT pk_component PRIMARY KEY (component_id),
  UNIQUE (sku),
  CONSTRAINT fk_component_category FOREIGN KEY (category_id) REFERENCES category (category_id),
  CONSTRAINT fk_component_socket FOREIGN KEY (socket_id) REFERENCES socket (socket_id),
  CONSTRAINT fk_component_memorytype FOREIGN KEY (memory_type_id) REFERENCES memorytype (memory_type_id),
  CHECK (component_id <> ''),
  CHECK (sku <> ''),
  CHECK (name <> ''),
  CHECK (unit_price >= 0)
);

CREATE TABLE inventory (
  component_id VARCHAR(15) NOT NULL,
  on_hand INT NOT NULL DEFAULT 0,
  CONSTRAINT pk_inventory PRIMARY KEY (component_id),
  CONSTRAINT fk_inventory_component FOREIGN KEY (component_id) REFERENCES component (component_id),
  CHECK (on_hand >= 0)
);

CREATE TABLE customer (
  customer_id VARCHAR(15) NOT NULL,
  email VARCHAR(255) NOT NULL,
  name VARCHAR(100) NOT NULL,
  CONSTRAINT pk_customer PRIMARY KEY (customer_id),
  UNIQUE (email),
  CHECK (customer_id <> ''),
  CHECK (email <> ''),
  CHECK (name <> '')
);

CREATE TABLE buildplan (
  plan_id VARCHAR(15) NOT NULL,
  customer_id VARCHAR(15) NOT NULL,
  name VARCHAR(100) NOT NULL,
  CONSTRAINT pk_buildplan PRIMARY KEY (plan_id),
  CONSTRAINT fk_buildplan_customer FOREIGN KEY (customer_id) REFERENCES customer (customer_id),
  CHECK (plan_id <> ''),
  CHECK (name <> '')
);

CREATE TABLE builditem (
  plan_id VARCHAR(15) NOT NULL,
  component_id VARCHAR(15) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  CONSTRAINT pk_builditem PRIMARY KEY (plan_id, component_id),
  CONSTRAINT fk_builditem_plan FOREIGN KEY (plan_id) REFERENCES buildplan (plan_id),
  CONSTRAINT fk_builditem_component FOREIGN KEY (component_id) REFERENCES component (component_id),
  CHECK (quantity > 0)
);

CREATE TABLE salesorder (
  order_id VARCHAR(15) NOT NULL,
  plan_id VARCHAR(15) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  placed_at TIMESTAMP NULL,
  expires_at TIMESTAMP NULL,
  CONSTRAINT pk_salesorder PRIMARY KEY (order_id),
  CONSTRAINT fk_salesorder_plan FOREIGN KEY (plan_id) REFERENCES buildplan (plan_id),
  CHECK (order_id <> ''),
  CHECK (status IN ('pending', 'paid', 'fulfilled', 'cancelled', 'expired'))
);

CREATE TABLE orderitem (
  order_id VARCHAR(15) NOT NULL,
  component_id VARCHAR(15) NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10, 2) NOT NULL,
  CONSTRAINT pk_orderitem PRIMARY KEY (order_id, component_id),
  CONSTRAINT fk_orderitem_order FOREIGN KEY (order_id) REFERENCES salesorder (order_id),
  CONSTRAINT fk_orderitem_component FOREIGN KEY (component_id) REFERENCES component (component_id),
  CHECK (quantity > 0),
  CHECK (unit_price >= 0)
);

CREATE TABLE payment (
  payment_id VARCHAR(15) NOT NULL,
  order_id VARCHAR(15) NOT NULL,
  provider_ref VARCHAR(100) DEFAULT NULL,
  amount DECIMAL(10, 2) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  CONSTRAINT pk_payment PRIMARY KEY (payment_id),
  UNIQUE (provider_ref),
  CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES salesorder (order_id),
  CHECK (payment_id <> ''),
  CHECK (amount > 0),
  CHECK (status IN ('pending', 'succeeded', 'failed', 'refunded'))
);


INSERT INTO category (category_id, name) VALUES
  ('CAT-CPU', 'CPU'),
  ('CAT-MOBO', 'Motherboard'),
  ('CAT-RAM', 'RAM'),
  ('CAT-GPU', 'GPU'),
  ('CAT-SSD', 'Storage'),
  ('CAT-PSU', 'PSU');

INSERT INTO socket (socket_id, name) VALUES
  ('SCK-AM5', 'AM5'),
  ('SCK-AM4', 'AM4'),
  ('SCK-LGA1700', 'LGA1700');

INSERT INTO memorytype (memory_type_id, name) VALUES
  ('MEM-DDR5', 'DDR5'),
  ('MEM-DDR4', 'DDR4');

INSERT INTO component (component_id, category_id, socket_id, memory_type_id, sku, name, unit_price, active) VALUES
  ('CMP-001', 'CAT-GPU', NULL, NULL, 'SKU-GPU-4070', 'NVIDIA GeForce RTX 4070 12GB GPU', 550.00, 1),
  ('CMP-002', 'CAT-CPU', 'SCK-AM5', NULL, 'SKU-CPU-7800X3D', 'AMD Ryzen 7 7800X3D CPU', 400.00, 1),
  ('CMP-003', 'CAT-RAM', NULL, 'MEM-DDR5', 'SKU-RAM-DDR5-32G', '32GB (2x16GB) DDR5-6000 RAM', 200.00, 1),
  ('CMP-004', 'CAT-MOBO', 'SCK-AM5', 'MEM-DDR5', 'SKU-MOBO-B650', 'B650 ATX Gaming Motherboard', 220.00, 1),
  ('CMP-005', 'CAT-SSD', NULL, NULL, 'SKU-SSD-1TB-NVME', '1TB PCIe 4.0 NVMe SSD', 90.00, 1),
  ('CMP-006', 'CAT-PSU', NULL, NULL, 'SKU-PSU-750G', '750W 80+ Gold Modular PSU', 110.00, 1),
  ('CMP-007', 'CAT-CPU', 'SCK-LGA1700', NULL, 'SKU-CPU-I5-14600K', 'Intel Core i5-14600K CPU', 310.00, 1),
  ('CMP-008', 'CAT-RAM', NULL, 'MEM-DDR4', 'SKU-RAM-DDR4-32G', '32GB (2x16GB) DDR4-3200 RAM', 75.00, 1);

INSERT INTO inventory (component_id, on_hand) VALUES
  ('CMP-001', 10),
  ('CMP-002', 8),
  ('CMP-003', 15),
  ('CMP-004', 6),
  ('CMP-005', 20),
  ('CMP-006', 12),
  ('CMP-007', 5),
  ('CMP-008', 10);

INSERT INTO customer (customer_id, email, name) VALUES
  ('CUST-001', 'demo@pcbuilders.com', 'Demo Builder');

INSERT INTO buildplan (plan_id, customer_id, name) VALUES
  ('PLN-001', 'CUST-001', 'High-End PC');

INSERT INTO builditem (plan_id, component_id, quantity) VALUES
  ('PLN-001', 'CMP-001', 1),
  ('PLN-001', 'CMP-002', 1),
  ('PLN-001', 'CMP-003', 1),
  ('PLN-001', 'CMP-004', 1);
