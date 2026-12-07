// Inventory module entry point
// Stores are split into separate files for maintainability:
//   - inventory-reg.js  → regInventory store (new product + catalog CRUD)
//   - inventory-edit.js → editInventory store (edit product + stock adjustments)
import "./inventory-reg";
import "./inventory-edit";
