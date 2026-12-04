import 'dart:convert';
import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../services/sync_and_gps_service.dart';

class MyOrdersScreen extends StatefulWidget {
  final ApiService api;
  final SyncAndGpsService syncService;

  const MyOrdersScreen({super.key, required this.api, required this.syncService});

  @override
  State<MyOrdersScreen> createState() => _MyOrdersScreenState();
}

class _MyOrdersScreenState extends State<MyOrdersScreen> {
  List<Map<String, dynamic>> _offlineOrders = [];
  List<dynamic> _onlineOrders = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final pending = await LocalDb.getPendingBookings();
    List<dynamic> online = [];
    try {
      if (await widget.syncService.isOnline()) {
        online = await widget.api.getBookings();
      }
    } catch (_) {}

    if (mounted) {
      setState(() {
        _offlineOrders = pending;
        _onlineOrders = online;
        _loading = false;
      });
    }
  }

  void _openOrderDetails({
    required String title,
    required String shopName,
    required String date,
    required String paymentType,
    required String status,
    required double total,
    required List<dynamic> items,
    double? subtotal,
    double? discount,
    String? notes,
  }) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(4)),
              ),
            ),
            const SizedBox(height: 12),
            Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            Text('$shopName • ${paymentType.toUpperCase()} • $date ($status)',
                style: TextStyle(color: Colors.grey.shade600, fontSize: 12)),
            const Divider(height: 20),
            ConstrainedBox(
              constraints: const BoxConstraints(maxHeight: 260),
              child: items.isEmpty
                  ? const Text('No item details available.')
                  : ListView.builder(
                      shrinkWrap: true,
                      itemCount: items.length,
                      itemBuilder: (_, i) {
                        final it = items[i];
                        final qty = (it['qty'] as num?)?.toDouble() ?? 0;
                        final price = (it['unit_price'] as num?)?.toDouble() ?? 0;
                        final lineTotal = (it['subtotal'] as num?)?.toDouble() ?? (qty * price);
                        final name = it['product_name'] ?? 'Product #${it['product_id']}';
                        final variant = it['variant_name'];
                        return ListTile(
                          dense: true,
                          contentPadding: EdgeInsets.zero,
                          title: Text(variant != null ? '$name ($variant)' : name,
                              style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text('Qty: $qty × Rs ${price.toStringAsFixed(0)}'),
                          trailing: Text('Rs ${lineTotal.toStringAsFixed(0)}',
                              style: const TextStyle(fontWeight: FontWeight.bold)),
                        );
                      },
                    ),
            ),
            if (notes != null && notes.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text('Notes: $notes', style: TextStyle(fontSize: 12, color: Colors.grey.shade700)),
            ],
            const Divider(height: 20),
            if (subtotal != null && discount != null)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Subtotal: Rs ${subtotal.toStringAsFixed(0)}'),
                  Text('Discount: Rs ${discount.toStringAsFixed(0)}'),
                ],
              ),
            const SizedBox(height: 6),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Net Total', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                Text('Rs ${total.toStringAsFixed(0)}',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Color(0xFF0F766E))),
              ],
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFF0F766E),
        foregroundColor: Colors.white,
        title: const Text('My Orders'),
        actions: [
          IconButton(
            icon: const Icon(Icons.sync),
            onPressed: () async {
              await widget.syncService.syncPendingBookings();
              await _load();
            },
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(12),
                children: [
                  if (_offlineOrders.isNotEmpty) ...[
                    const Text('Pending Offline Sync',
                        style: TextStyle(fontWeight: FontWeight.bold, color: Colors.orange)),
                    const SizedBox(height: 6),
                    ..._offlineOrders.map((o) {
                      final payload = Map<String, dynamic>.from(jsonDecode(o['payload_json'] as String));
                      return Card(
                        color: Colors.orange.shade50,
                        child: ListTile(
                          leading: const Icon(Icons.cloud_upload, color: Colors.orange),
                          title: Text(o['shop_name'] ?? 'Shop', style: const TextStyle(fontWeight: FontWeight.bold)),
                          subtitle: Text('${o['booking_date']}  |  ${o['payment_type']}'),
                          trailing: Text('Rs ${(o['grand_total'] as num).toStringAsFixed(0)}',
                              style: const TextStyle(fontWeight: FontWeight.bold)),
                          onTap: () => _openOrderDetails(
                            title: 'Offline Order',
                            shopName: o['shop_name'] ?? 'Shop',
                            date: o['booking_date'] ?? '',
                            paymentType: o['payment_type'] ?? 'cash',
                            status: 'Pending Sync',
                            total: (o['grand_total'] as num).toDouble(),
                            items: List<dynamic>.from(payload['items'] ?? []),
                            notes: payload['notes']?.toString(),
                          ),
                        ),
                      );
                    }),
                    const Divider(height: 24),
                  ],
                  const Text('Synced Orders', style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 6),
                  if (_onlineOrders.isEmpty)
                    const Padding(
                      padding: EdgeInsets.all(20),
                      child: Center(child: Text('No synced orders found (or currently offline).')),
                    )
                  else
                    ..._onlineOrders.map((b) => Card(
                          child: ListTile(
                            title: Text('${b['booking_no']} — ${b['shop_name']}',
                                style: const TextStyle(fontWeight: FontWeight.bold)),
                            subtitle: Text('${b['booking_date']}  |  Status: ${b['status']}'),
                            trailing: Text('Rs ${(b['grand_total'] as num).toStringAsFixed(0)}',
                                style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF0F766E))),
                            onTap: () => _openOrderDetails(
                              title: b['booking_no'] ?? 'Order',
                              shopName: b['shop_name'] ?? 'Shop',
                              date: b['booking_date'] ?? '',
                              paymentType: b['payment_type'] ?? 'cash',
                              status: b['status'] ?? 'booked',
                              total: (b['grand_total'] as num).toDouble(),
                              subtotal: (b['subtotal'] as num?)?.toDouble(),
                              discount: (b['discount'] as num?)?.toDouble(),
                              items: List<dynamic>.from(b['items'] ?? []),
                              notes: b['notes']?.toString(),
                            ),
                          ),
                        )),
                ],
              ),
            ),
    );
  }
}
