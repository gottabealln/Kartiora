# Kartiora Multi-Seller Invoice System

## 1. Architecture & Data Model
- `seller_invoice_settings`: Per-seller branding, prefix, GSTIN/PAN, state, bank/UPI toggle, template (`modern` | `classic` | `minimal`), accent color, signature image, and terms.
- `invoice_sequences`: Atomic counter per `(vendor_id, financial_year, document_type)` locked via `SELECT ... FOR UPDATE` inside `DB::transaction()`.
- `seller_invoices`: Immutable issued invoices and credit/debit notes with non-sequential `public_id` (ULID), integer paise totals, full JSON `snapshot`, `irn_data` (e-invoice ready placeholder), private `pdf_path`, and SHA-256 `pdf_checksum`.
- `seller_invoice_items`: Immutable line-item snapshots with HSN, quantity, taxable value, CGST/SGST or IGST splits.
- `seller_invoice_events`: Audit trail (`generated`, `emailed`, `downloaded`, `credit_note_issued`, `verified`).

## 2. Sequential Numbering & Immutability
- Financial year runs **April 1 – March 31** (e.g., `26-27`).
- Format: `{PREFIX}/{FY}/{000001}` (e.g., `INV/26-27/000001`, `CN/26-27/000001`), unique per seller per FY.
- **Idempotency:** `SellerInvoiceService::issueForOrder($order)` always returns the existing invoice for `(order_id, vendor_id, 'invoice')`.
- **Immutability:** Once issued, invoices are never edited or deleted; corrections use linked sequential Credit Notes (`issueCreditNote()`).

## 3. Adding a New PDF Template
Create `resources/views/invoices/templates/<name>.blade.php`, add `<name>` to `SellerInvoiceService::TEMPLATES`, and add it to the template dropdown in `resources/views/invoices/admin/settings.blade.php`.

## 4. Compliance & CA Review Note
- GST invoice fields (GSTIN, HSN/SAC, CGST/SGST vs IGST, place of supply) and e-invoicing (`irn_data`) are configurable per seller.
- Sellers should confirm their GST registration, turnover thresholds, and e-invoicing (IRN) obligations with their Chartered Accountant (CA).
- **Platform Billing:** `seller_invoices.issuer_type` (`seller` | `platform`) is pre-designed so Kartiora's own subscription invoices to sellers can be added separately using Kartiora branding.
