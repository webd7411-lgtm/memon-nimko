import 'dart:async';
import 'dart:convert';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:geolocator/geolocator.dart';
import 'api_service.dart';
import 'local_db.dart';

class SyncAndGpsService {
  final ApiService api;
  Timer? _gpsTimer;
  StreamSubscription? _connSub;

  SyncAndGpsService(this.api);

  Future<bool> isOnline() async {
    final result = await Connectivity().checkConnectivity();
    return !result.contains(ConnectivityResult.none);
  }

  /// Sync master data (assigned area shops + products) and push any queued offline orders/GPS.
  Future<void> fullSync() async {
    if (!await isOnline()) return;

    await syncPendingBookings();
    await syncPendingLocations();

    final master = await api.syncMasterData();
    if (master['success'] == true) {
      await LocalDb.saveMasterData(
        master['shops'] ?? [],
        master['products'] ?? [],
      );
    }
  }

  Future<int> syncPendingBookings() async {
    if (!await isOnline()) return 0;
    final pending = await LocalDb.getPendingBookings();
    if (pending.isEmpty) return 0;

    final payloads = pending
        .map((row) => Map<String, dynamic>.from(jsonDecode(row['payload_json'] as String)))
        .toList();

    final res = await api.syncOfflineBookings(payloads);
    int syncedCount = 0;
    for (final r in (res['results'] ?? [])) {
      if (r['success'] == true && r['client_uuid'] != null) {
        await LocalDb.deletePendingBooking(r['client_uuid'] as String);
        syncedCount++;
      }
    }
    return syncedCount;
  }

  Future<void> syncPendingLocations() async {
    if (!await isOnline()) return;
    final rows = await LocalDb.getPendingLocations();
    if (rows.isEmpty) return;

    final ids = rows.map((e) => e['id'] as int).toList();
    final payload = rows.map((e) => {
      'latitude': e['latitude'],
      'longitude': e['longitude'],
      'accuracy': e['accuracy'],
      'speed': e['speed'],
      'is_offline_sync': true,
      'recorded_at': e['recorded_at'],
    }).toList();

    await api.sendLocations(payload);
    await LocalDb.deletePendingLocations(ids);
  }

  void startAutoSyncListener() {
    _connSub?.cancel();
    _connSub = Connectivity().onConnectivityChanged.listen((results) async {
      if (!results.contains(ConnectivityResult.none)) {
        try {
          await syncPendingBookings();
          await syncPendingLocations();
        } catch (_) {}
      }
    });
  }

  Future<void> startLiveTracking() async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) return;

    LocationPermission perm = await Geolocator.checkPermission();
    if (perm == LocationPermission.denied) {
      perm = await Geolocator.requestPermission();
    }
    if (perm == LocationPermission.denied || perm == LocationPermission.deniedForever) {
      return;
    }

    await _captureAndSendPoint();
    _gpsTimer?.cancel();
    _gpsTimer = Timer.periodic(const Duration(seconds: 30), (_) => _captureAndSendPoint());
  }

  Future<void> _captureAndSendPoint() async {
    try {
      final pos = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );
      final point = {
        'latitude': pos.latitude,
        'longitude': pos.longitude,
        'accuracy': pos.accuracy,
        'speed': pos.speed,
        'recorded_at': DateTime.now().toUtc().toIso8601String(),
      };

      if (await isOnline()) {
        await api.sendLocations([point]);
        await syncPendingLocations();
      } else {
        await LocalDb.queueLocation(point);
      }
    } catch (_) {}
  }

  void dispose() {
    _gpsTimer?.cancel();
    _connSub?.cancel();
  }
}
