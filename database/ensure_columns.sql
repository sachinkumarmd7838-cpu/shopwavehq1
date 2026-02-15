-- Ensure admin table has avatar column
ALTER TABLE admins ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;

-- Ensure orders table has rejection_reason column
ALTER TABLE orders ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL;
