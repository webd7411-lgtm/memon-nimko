import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../services/sync_and_gps_service.dart';
import 'create_order_screen.dart';

class ShopsMapScreen extends StatefulWidget {
  final ApiService api;
  final SyncAndGpsService syncService;

  const ShopsMapScreen({super.key, required this.api, required this.syncService});

  @override
  State<ShopsMapScreen> createState() => _ShopsMapScreenState();
}

class _ShopsMapScreenState extends State<ShopsMapScreen> {
  List<Map<String, dynamic>> _shops = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadShops();
  }

  Future<void> _loadShops() async {
    final all = await LocalDb.getShops();
    setState(() {
      _shops = all.where((s) => s['latitude'] != null && s['longitude'] != null).toList();
      _loading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final initialCenter = _shops.isNotEmpty
        ? LatLng((_shops.first['latitude'] as num).toDouble(), (_shops.first['longitude'] as num).toDouble())
        : const LatLng(24.8607, 67.0011);

    return Scaffold(
      appBar: AppBar(title: Text('Area Shops Map (${_shops.length})')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _shops.isEmpty
              ? const Center(
                  child: Padding(
                    padding: EdgeInsets.all(24),
                    child: Text(
                      'No shops with GPS coordinates found in your assigned area. Please sync data or ask Admin to set shop coordinates.',
                      textAlign: TextAlign.center,
                    ),
                  ),
                )
              : FlutterMap(
                  options: MapOptions(initialCenter: initialCenter, initialZoom: 13),
                  children: [
                    TileLayer(
                      urlTemplate: 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png',
                      userAgentPackageName: 'com.memonnimko.orderbooker',
                    ),
                    MarkerLayer(
                      markers: _shops.map((shop) {
                        final point = LatLng(
                          (shop['latitude'] as num).toDouble(),
                          (shop['longitude'] as num).toDouble(),
                        );
                        return Marker(
                          point: point,
                          width: 44,
                          height: 44,
                          child: GestureDetector(
                            onTap: () => _showShopSheet(shop),
                            child: const Icon(Icons.location_on, color: Color(0xFF0F766E), size: 38),
                          ),
                        );
                      }).toList(),
                    ),
                  ],
                ),
    );
  }

  void _showShopSheet(Map<String, dynamic> shop) {
    showModalBottomSheet(
      context: context,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(shop['shop_name'] ?? '', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 4),
            Text('Area: ${shop['area'] ?? '-'}  |  Owner: ${shop['owner_name'] ?? '-'}'),
            Text('Balance: Rs ${(shop['current_balance'] ?? 0).toString()}'),
            const SizedBox(height: 16),
            FilledButton.icon(
              icon: const Icon(Icons.add_shopping_cart),
              label: const Text('Book Order for This Shop'),
              onPressed: () {
                Navigator.pop(ctx);
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => CreateOrderScreen(
                      api: widget.api,
                      syncService: widget.syncService,
                      preselectedShopId: shop['id'] as int,
                    ),
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}
