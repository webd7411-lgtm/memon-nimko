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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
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
                    const Text('Pending Offline Sync', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.orange)),
                    const SizedBox(height: 6),
                    ..._offlineOrders.map((o) => Card(
                          color: Colors.orange.shade50,
                          child: ListTile(
                            leading: const Icon(Icons.cloud_upload, color: Colors.orange),
                            title: Text(o['shop_name'] ?? 'Shop'),
                            subtitle: Text('${o['booking_date']}  |  ${o['payment_type']}'),
                            trailing: Text('Rs ${(o['grand_total'] as num).toStringAsFixed(0)}',
                                style: const TextStyle(fontWeight: FontWeight.bold)),
                          ),
                        )),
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
                            title: Text('${b['booking_no']} — ${b['shop_name']}'),
                            subtitle: Text('${b['booking_date']}  |  Status: ${b['status']}'),
                            trailing: Text('Rs ${(b['grand_total'] as num).toStringAsFixed(0)}',
                                style: const TextStyle(fontWeight: FontWeight.bold)),
                          ),
                        )),
                ],
              ),
            ),
    );
  }
}
