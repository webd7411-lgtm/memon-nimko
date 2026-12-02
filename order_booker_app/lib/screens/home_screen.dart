import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../services/sync_and_gps_service.dart';
import 'create_order_screen.dart';
import 'login_screen.dart';
import 'my_orders_screen.dart';
import 'shops_map_screen.dart';

class HomeScreen extends StatefulWidget {
  final ApiService api;
  final SyncAndGpsService syncService;

  const HomeScreen({super.key, required this.api, required this.syncService});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _pendingCount = 0;
  int _shopsCount = 0;
  bool _syncing = false;
  bool _online = true;

  @override
  void initState() {
    super.initState();
    widget.syncService.startAutoSyncListener();
    _initHome();
  }

  Future<void> _initHome() async {
    await _refreshLocalCounts();
    if (mounted) {
      await _askLocationDisclosureAndStartTracking();
    }
    await _syncNow();
  }

  /// Play Store policy requires a prominent disclosure before requesting location permission.
  Future<void> _askLocationDisclosureAndStartTracking() async {
    final proceed = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        title: const Text('Location Access Required'),
        content: const Text(
          'This app collects your GPS location to show nearby registered shops on the map and share your live field location with your distributor while you are on duty.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Not Now')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Allow & Continue')),
        ],
      ),
    );
    if (proceed == true) {
      await widget.syncService.startLiveTracking();
    }
  }

  Future<void> _refreshLocalCounts() async {
    final pending = await LocalDb.getPendingBookings();
    final shops = await LocalDb.getShops();
    final online = await widget.syncService.isOnline();
    if (mounted) {
      setState(() {
        _pendingCount = pending.length;
        _shopsCount = shops.length;
        _online = online;
      });
    }
  }

  Future<void> _syncNow() async {
    setState(() => _syncing = true);
    try {
      await widget.syncService.fullSync();
    } catch (_) {}
    await _refreshLocalCounts();
    if (mounted) setState(() => _syncing = false);
  }

  Future<void> _logout() async {
    widget.syncService.dispose();
    await widget.api.logout();
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(
        builder: (_) => LoginScreen(api: widget.api, syncService: widget.syncService),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Order Booker'),
        actions: [
          IconButton(
            icon: _syncing
                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.sync),
            onPressed: _syncing ? null : _syncNow,
            tooltip: 'Sync Data',
          ),
          IconButton(icon: const Icon(Icons.logout), onPressed: _logout),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _syncNow,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              color: _online ? Colors.teal.shade50 : Colors.orange.shade50,
              child: ListTile(
                leading: Icon(
                  _online ? Icons.cloud_done : Icons.cloud_off,
                  color: _online ? Colors.teal : Colors.orange,
                ),
                title: Text(_online ? 'Online Mode' : 'Offline Mode (Orders saved locally)'),
                subtitle: Text('Assigned Area Shops: $_shopsCount  |  Pending Sync: $_pendingCount'),
              ),
            ),
            const SizedBox(height: 16),
            _MenuCard(
              icon: Icons.add_shopping_cart,
              title: 'New Order Booking',
              subtitle: 'Select shop from assigned area & book order (Online / Offline)',
              onTap: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => CreateOrderScreen(api: widget.api, syncService: widget.syncService),
                  ),
                );
                _refreshLocalCounts();
              },
            ),
            const SizedBox(height: 12),
            _MenuCard(
              icon: Icons.map_outlined,
              title: 'Area Shops Map',
              subtitle: 'View all registered shops of your assigned area on map',
              onTap: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => ShopsMapScreen(api: widget.api, syncService: widget.syncService),
                  ),
                );
                _refreshLocalCounts();
              },
            ),
            const SizedBox(height: 12),
            _MenuCard(
              icon: Icons.receipt_long,
              title: 'My Orders & Offline Queue',
              subtitle: 'View booked orders and pending offline sync ($_pendingCount)',
              onTap: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => MyOrdersScreen(api: widget.api, syncService: widget.syncService),
                  ),
                );
                _refreshLocalCounts();
              },
            ),
          ],
        ),
      ),
    );
  }
}

class _MenuCard extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  const _MenuCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 1,
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
        leading: CircleAvatar(
          backgroundColor: const Color(0xFF0F766E).withOpacity(0.12),
          child: Icon(icon, color: const Color(0xFF0F766E)),
        ),
        title: Text(title, style: const TextStyle(fontWeight: FontWeight.bold)),
        subtitle: Text(subtitle),
        trailing: const Icon(Icons.chevron_right),
        onTap: onTap,
      ),
    );
  }
}
