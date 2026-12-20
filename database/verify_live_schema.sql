-- Run while connected to the live POS database.
-- This is read-only. Save the result and share it for schema validation.

SELECT DATABASE() AS selected_database, VERSION() AS mysql_version;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','product','brands','categories','orders','order_item',
    'suppliers','purchase_orders','purchase_order_item','stock_movement'
  )
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','product','brands','categories','orders','order_item',
    'suppliers','purchase_orders','purchase_order_item','stock_movement'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME, NON_UNIQUE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','product','brands','categories','orders','order_item',
    'suppliers','purchase_orders','purchase_order_item','stock_movement'
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
