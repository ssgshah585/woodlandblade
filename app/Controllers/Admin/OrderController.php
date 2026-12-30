<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Libraries\SimplePdf;
use App\Models\Order;
use App\Services\InventoryService;
use App\Services\UnconfirmedOrderDeletion;
use App\Services\MailService;

class OrderController
{
    public function index(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        $payStatus = (string) $request->query('payment_status', '');
        $orderStatus = (string) $request->query('order_status', '');
        $start = (string) $request->query('start', '');
        $end = (string) $request->query('end', '');

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $like = "%{$q}%";
            $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.guest_email LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($payStatus !== '') {
            $where[] = 'o.payment_status = ?';
            $params[] = $payStatus;
        }
        if ($orderStatus !== '') {
            $where[] = 'o.order_status = ?';
            $params[] = $orderStatus;
        }
        if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $where[] = 'o.placed_at >= ?';
            $params[] = $start . ' 00:00:00';
        }
        if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $where[] = 'o.placed_at <= ?';
            $params[] = $end . ' 23:59:59';
        }

        $canDelete = UnconfirmedOrderDeletion::enabled();
        $eligibility = $canDelete ? UnconfirmedOrderDeletion::ELIGIBLE : '0';
        $orders = Database::fetchAll(
            'SELECT o.*, (' . $eligibility . ') AS can_delete, oa.platform AS attr_platform, oa.link_slug_snapshot AS attr_slug
             FROM orders o
             LEFT JOIN order_attributions oa ON oa.order_id = o.id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY o.placed_at DESC, o.id DESC LIMIT 200',
            $params
        );

        Response::html(View::render('admin/orders/index', [
            'pageTitle' => 'Orders Management | Woodland Blade Admin',
            'activeNav' => 'orders',
            'orders' => $orders,
            'canDelete' => $canDelete,
            'filters' => ['q' => $q, 'payment_status' => $payStatus, 'order_status' => $orderStatus, 'start' => $start, 'end' => $end],
        ], 'layouts/admin'));
    }

    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $order = Order::findDetailed($id);
        if (!$order) {
            Response::notFound();
            return;
        }

        Response::html(View::render('admin/orders/detail', [
            'pageTitle' => "Order {$order['order_number']} | Woodland Blade Admin",
            'activeNav' => 'orders',
            'order' => $order,
            'canDelete' => UnconfirmedOrderDeletion::enabled() && UnconfirmedOrderDeletion::eligible($id),
        ], 'layouts/admin'));
    }

    public function deleteUnconfirmed(Request $request, array $params): void
    {
        $pin = $request->input('delete_pin', '');
        $number = $request->input('order_number', '');
        try {
            $deleted = UnconfirmedOrderDeletion::delete(
                (int) $params['id'], is_string($number) ? $number : '', is_string($pin) ? $pin : ''
            );
            Session::flash('success', 'Order ' . $deleted . ' was deleted.');
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('[Order deletion] ' . $e->getMessage());
            Session::flash('error', 'Could not delete the order. Refresh the list and try again.');
        }
        Response::redirect('/admin/orders');
    }

    public function updateStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $order = Order::findDetailed($id);
        if (!$order) {
            Response::notFound();
            return;
        }

        $newStatus = (string) $request->input('order_status', '');
        $validStatuses = ['new', 'awaiting_payment', 'payment_under_review', 'payment_confirmed', 'processing', 'packed', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($newStatus, $validStatuses, true)) {
            Session::flash('error', 'Invalid order status selected.');
            Response::redirect('/admin/orders/' . $id);
            return;
        }

        $note = trim((string) $request->input('note', ''));
        $adminId = (int) Session::get('admin_id');
        $now = gmdate('Y-m-d H:i:s');

        // Enforce advance-payment dispatch lock if unverified
        if (in_array($newStatus, ['processing', 'packed', 'shipped', 'delivered'], true) &&
            in_array($order['payment_status'], ['awaiting_payment', 'payment_proof_submitted', 'verification_pending', 'payment_rejected'], true)) {
            Session::flash('error', 'Cannot move order to fulfillment before advance payment has been independently verified.');
            Response::redirect('/admin/orders/' . $id);
            return;
        }

        Database::transaction(function () use ($id, $order, $newStatus, $note, $adminId, $now) {
            Database::execute('UPDATE orders SET order_status = ?, updated_at = ? WHERE id = ?', [$newStatus, $now, $id]);
            if ($newStatus === 'cancelled') {
                (new InventoryService())->releaseReservation($id, $adminId, $note ?: 'Order cancelled by administrator');
            }
            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, changed_by_admin_id, created_at)
                 VALUES (?, "order", ?, ?, ?, ?, ?)',
                [$id, $order['order_status'], $newStatus, $note ?: null, $adminId, $now]
            );
            Security::auditLog($adminId, 'order.status_updated', 'order', $id, ['status' => $order['order_status']], ['status' => $newStatus]);
        });

        try {
            $updated = Order::findDetailed($id);
            (new MailService())->sendTemplate(
                $updated['guest_email'],
                $updated['customer_name'],
                "Order {$updated['order_number']} Status Update",
                'order_status_update',
                ['order' => $updated, 'note' => $note, 'shipment' => $updated['shipments'][0] ?? null],
                'order',
                $id
            );
        } catch (\Throwable) {
        }

        Session::flash('success', 'Order status updated.');
        Response::redirect('/admin/orders/' . $id);
    }

    public function saveShipment(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $order = Order::findDetailed($id);
        if (!$order) {
            Response::notFound();
            return;
        }
        $carrier = trim((string) $request->input('carrier', 'DHL Express'));
        $trackingNumber = trim((string) $request->input('tracking_number', ''));
        $trackingUrl = trim((string) $request->input('tracking_url', ''));
        $actualCost = max(0.0, (float) $request->input('shipping_cost_actual', 0));
        $deliveryStatus = (string) $request->input('delivery_status', 'in_transit');
        $adminId = (int) Session::get('admin_id');
        $now = gmdate('Y-m-d H:i:s');

        Database::transaction(function () use ($id, $carrier, $trackingNumber, $trackingUrl, $actualCost, $deliveryStatus, $adminId, $now) {
            Database::insert(
                'INSERT INTO shipments (order_id, carrier, tracking_number, tracking_url, shipping_cost_actual, shipped_at, delivery_status, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $carrier, $trackingNumber, $trackingUrl ?: null, $actualCost, $now, $deliveryStatus, $adminId, $now, $now]
            );
            Database::execute('UPDATE orders SET shipping_cost_actual = ?, order_status = "shipped", updated_at = ? WHERE id = ?', [$actualCost, $now, $id]);
            Database::insert(
                'INSERT INTO order_status_history (order_id, status_type, old_status, new_status, note, changed_by_admin_id, created_at)
                 VALUES (?, "order", "packed", "shipped", ?, ?, ?)',
                [$id, "Dispatched via {$carrier} (Tracking: {$trackingNumber})", $adminId, $now]
            );
        });

        try {
            $updated = Order::findDetailed($id);
            (new MailService())->sendTemplate(
                $updated['guest_email'],
                $updated['customer_name'],
                "Your Order {$updated['order_number']} Has Shipped",
                'order_status_update',
                ['order' => $updated, 'shipment' => $updated['shipments'][0] ?? null, 'note' => "Tracking: {$trackingNumber}"],
                'order',
                $id
            );
        } catch (\Throwable) {
        }

        Session::flash('success', 'Shipment tracking & carrier cost saved.');
        Response::redirect('/admin/orders/' . $id);
    }

    public function updateNotes(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE orders SET admin_notes = ? WHERE id = ?', [trim((string) $request->input('admin_notes', '')), $id]);
        Session::flash('success', 'Administrative notes saved.');
        Response::redirect('/admin/orders/' . $id);
    }

    public function printInvoice(Request $request, array $params): void
    {
        $order = Order::findDetailed((int) ($params['id'] ?? 0));
        if (!$order) {
            Response::notFound();
            return;
        }
        Response::html(View::render('admin/orders/print_invoice', ['order' => $order, 'pageTitle' => 'Invoice ' . $order['order_number']], 'layouts/print'));
    }

    public function printPackingSlip(Request $request, array $params): void
    {
        $order = Order::findDetailed((int) ($params['id'] ?? 0));
        if (!$order) {
            Response::notFound();
            return;
        }
        Response::html(View::render('admin/orders/print_packing_slip', ['order' => $order, 'pageTitle' => 'Packing Slip ' . $order['order_number']], 'layouts/print'));
    }

    public function pdfInvoice(Request $request, array $params): void
    {
        $order = Order::findDetailed((int) ($params['id'] ?? 0));
        if (!$order) {
            Response::notFound();
            return;
        }
        $pdf = new SimplePdf();
        $pdf->brandHeader('COMMERCIAL INVOICE', 'Order: ' . $order['order_number'], 'Date: ' . substr($order['placed_at'], 0, 10));
        $pdf->sectionHeading('Customer & Shipping Details');
        $pdf->keyValueRow('Customer', $order['customer_name'] . ' (' . $order['guest_email'] . ')');
        $pdf->keyValueRow('Destination', $order['shipping_address'] . ', ' . $order['shipping_city'] . ', ' . $order['shipping_country_name']);
        $pdf->keyValueRow('Payment Status', strtoupper(str_replace('_', ' ', $order['payment_status'])));
        $pdf->setY($pdf->y() + 8);
        $pdf->sectionHeading('Itemized Pieces');
        $rows = [];
        foreach ($order['items'] as $it) {
            $desc = $it['product_name_snapshot'] . ($it['variant_name_snapshot'] ? ' - ' . $it['variant_name_snapshot'] : '');
            if (!empty($it['is_personalized'])) {
                $desc .= ' [Engraved: ' . ($it['personalization_text'] ?: 'Logo') . ']';
            }
            $rows[] = [
                $it['sku_snapshot'],
                $desc,
                (string) $it['quantity'],
                money($it['unit_price_snapshot'], $order['currency_code']),
                money($it['line_total'], $order['currency_code']),
            ];
        }
        $pdf->table([
            ['label' => 'SKU', 'width' => 85, 'align' => 'L'],
            ['label' => 'Description', 'width' => 235, 'align' => 'L'],
            ['label' => 'Qty', 'width' => 45, 'align' => 'C'],
            ['label' => 'Unit Price', 'width' => 75, 'align' => 'R'],
            ['label' => 'Total', 'width' => 75, 'align' => 'R'],
        ], $rows);
        $pdf->sectionHeading('Totals & Payment Summary');
        $pdf->keyValueRow('Subtotal', money($order['subtotal'], $order['currency_code']));
        $pdf->keyValueRow('Discount', '-' . money($order['discount_amount'], $order['currency_code']));
        $pdf->keyValueRow('Shipping & Freight', money($order['shipping_amount'], $order['currency_code']));
        $pdf->keyValueRow('Tax', money($order['tax_amount'], $order['currency_code']));
        $pdf->keyValueRow('Grand Total', money($order['grand_total'], $order['currency_code']), true, true);
        $pdf->keyValueRow('Verified Amount Paid', money($order['amount_paid'], $order['currency_code']), false, false);
        $pdf->keyValueRow('Remaining Balance Due', money($order['balance_due'], $order['currency_code']), true, true);

        Response::pdf('Invoice-' . $order['order_number'] . '.pdf', $pdf->output());
    }

    public function pdfPackingSlip(Request $request, array $params): void
    {
        $order = Order::findDetailed((int) ($params['id'] ?? 0));
        if (!$order) {
            Response::notFound();
            return;
        }
        $pdf = new SimplePdf();
        $pdf->brandHeader('PACKING SLIP', 'Order: ' . $order['order_number'], 'Date: ' . substr($order['placed_at'], 0, 10));
        $pdf->sectionHeading('Ship To');
        $pdf->keyValueRow('Recipient', $order['customer_name'] . ' | Tel: ' . $order['customer_phone']);
        $pdf->keyValueRow('Address', $order['shipping_address'] . ', ' . $order['shipping_city'] . ' ' . $order['shipping_postal_code']);
        $pdf->keyValueRow('Country', $order['shipping_country_name']);
        $pdf->setY($pdf->y() + 8);
        $pdf->sectionHeading('Packaged Items (Inspection Required)');
        $rows = [];
        foreach ($order['items'] as $it) {
            $desc = $it['product_name_snapshot'] . ($it['variant_name_snapshot'] ? ' (' . $it['variant_name_snapshot'] . ')' : '');
            if (!empty($it['is_personalized'])) {
                $desc .= ' [ENGRAVE: ' . ($it['personalization_text'] ?: 'Custom Logo') . ']';
            }
            $rows[] = [
                $it['sku_snapshot'],
                $desc,
                (string) $it['quantity'],
                ((int) $it['weight_grams_snapshot'] * (int) $it['quantity']) . ' g',
                '[  ] Checked',
            ];
        }
        $pdf->table([
            ['label' => 'SKU', 'width' => 95, 'align' => 'L'],
            ['label' => 'Item', 'width' => 235, 'align' => 'L'],
            ['label' => 'Qty', 'width' => 45, 'align' => 'C'],
            ['label' => 'Weight', 'width' => 70, 'align' => 'R'],
            ['label' => 'QC', 'width' => 70, 'align' => 'C'],
        ], $rows);
        Response::pdf('PackingSlip-' . $order['order_number'] . '.pdf', $pdf->output());
    }

    public function exportCsv(Request $request): void
    {
        $rows = Database::fetchAll(
            'SELECT order_number, customer_name, guest_email, shipping_country_name, currency_code, subtotal, discount_amount, shipping_amount, tax_amount, grand_total, amount_paid, balance_due, payment_status, order_status, placed_at, paid_at
             FROM orders ORDER BY placed_at DESC'
        );
        $out = [];
        foreach ($rows as $r) {
            $out[] = array_values($r);
        }
        Response::csv('woodland-blade-orders-' . gmdate('Y-m-d') . '.csv', [
            'Order Number', 'Customer', 'Email', 'Country', 'Currency', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Grand Total', 'Amount Paid', 'Balance Due', 'Payment Status', 'Order Status', 'Placed UTC', 'Paid UTC',
        ], $out);
    }
}

