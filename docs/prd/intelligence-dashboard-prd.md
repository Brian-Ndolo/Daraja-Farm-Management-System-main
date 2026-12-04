# Intelligence Dashboard PRD

## Overview

The Intelligence Dashboard provides real-time analytics and insights for farm management operations, focusing on inventory performance, order trends, and financial metrics.

## Goals

- Visualize stock levels and movement patterns
- Track order fulfillment and revenue
- Monitor product performance by category
- Enable data-driven inventory decisions

## Core Features

### 1. Dashboard Overview
- Total inventory value
- Low stock alerts
- Recent orders count
- Revenue this month

### 2. Inventory Analytics
- Stock movement trends
- Products running low (threshold based alerts)
- Category-wise inventory breakdown
- Monthly inventory reports

### 3. Order Analytics
- Order volume by day/week/month
- Average order value
- Payment method distribution (M-Pesa vs. Pending)
- Order status breakdown

### 4. Financial Reports
- Revenue by product category
- Cost of goods sold
- Profit margins
- Monthly financial summaries

## Data Sources

- `products` table - inventory levels, pricing, categories
- `grocery_products` table - grocery inventory
- `stock_movements` table - inventory change history
- `orders` table - order totals, status, dates
- `grocery_orders` table - grocery order data
- `order_items` and `grocery_order_items` - order line items

## Technical Constraints

- Read-only access to database views
- API rate limiting considerations
- Report generation should be cached
- Export options: CSV, Excel, PDF

## Future Enhancements

- Predictive inventory modeling
- Automated reorder recommendations
- Farmer performance analytics
- Customer behavior insights