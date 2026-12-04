-- Migration: Seed products table with fruit/vegetable items
-- Purpose: Populate products table for fruit-vegetable-sales.php

INSERT INTO `products` (`id`, `name`, `category`, `price`, `image`, `is_organic`, `stock_quantity`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Fresh Tomatoes', 'Vegetables', 50.00, 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?q=80&w=400', 1, 150, 'Organic fresh tomatoes from local farms', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(2, 'Onions', 'Vegetables', 30.00, 'https://images.unsplash.com/photo-1580201092675-a0a6a6cafbb1?q=80&w=400', 0, 200, 'Fresh red and white onions', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(3, 'Carrots', 'Vegetables', 35.00, 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=400', 1, 120, 'Organic carrots rich in vitamins', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(4, 'Bananas', 'Fruits', 40.00, 'https://images.unsplash.com/photo-1603833665858-e61d17a86224?q=80&w=400', 1, 180, 'Sweet organic bananas', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(5, 'Apples', 'Fruits', 65.00, 'https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?q=80&w=400', 0, 80, 'Fresh red apples', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(6, 'Oranges', 'Fruits', 45.00, 'https://images.unsplash.com/photo-1558002210-5fa7b9e4e6d5?q=80&w=400', 1, 95, 'Sweet orange fruits', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(7, 'Sweet Potatoes', 'Vegetables', 40.00, 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=400', 1, 110, 'Organic sweet potatoes', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(8, 'Spinach', 'Vegetables', 55.00, 'https://images.unsplash.com/photo-1556912166-fbc849323b8e?q=80&w=400', 1, 75, 'Fresh organic spinach leaves', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(9, 'Beans', 'Vegetables', 60.00, 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=400', 0, 90, 'Fresh green beans', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(10, 'Cabbage', 'Vegetables', 45.00, 'https://images.unsplash.com/photo-1580201092675-a0a6a6cafbb1?q=80&w=400', 1, 85, 'Organic cabbage heads', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(11, 'Potatoes', 'Vegetables', 30.00, 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=400', 0, 200, 'Fresh white potatoes', '2025-03-20 20:25:05', '2025-03-20 20:25:05'),
(12, 'Mangoes', 'Fruits', 70.00, 'https://www.google.com/imgres?q=mango&imgurl=https%3A%2F%2Flistonic.com%2Fphimageproxy%2Flistonic%2Fproducts%2Fmango.webp', 0, 65, 'Sweet mango fruits', '2025-03-20 20:25:05', '2025-03-20 20:25:05');

-- Create indexes on new products table
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category` (`category`);