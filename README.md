##  Query 1
```sql
SELECT 
    part_code,
    part_name,
    current_stock,
    minimum_stock,
    current_stock - minimum_stock AS stock_defisit
FROM spare_parts
WHERE current_stock <= minimum_stock
ORDER BY current_stock:```
