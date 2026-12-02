import 'dart:convert';
import 'package:path/path.dart';
import 'package:sqflite/sqflite.dart';

class LocalDb {
  static Database? _db;

  static Future<Database> get instance async {
    if (_db != null) return _db!;
    final dbPath = await getDatabasesPath();
    _db = await openDatabase(
      join(dbPath, 'order_booker.db'),
      version: 1,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE shops (
            id INTEGER PRIMARY KEY,
            shop_name TEXT,
            owner_name TEXT,
            phone TEXT,
            area TEXT,
            address TEXT,
            latitude REAL,
            longitude REAL,
            current_balance REAL,
            effective_discount REAL
          )
        ''');

        await db.execute('''
          CREATE TABLE products (
            id INTEGER PRIMARY KEY,
            item_name TEXT,
            item_code TEXT,
            category_name TEXT,
            unit_name TEXT,
            price REAL,
            available_stock REAL,
            variants_json TEXT
          )
        ''');

        await db.execute('''
          CREATE TABLE pending_bookings (
            client_uuid TEXT PRIMARY KEY,
            distributor_customer_id INTEGER,
            shop_name TEXT,
            payment_type TEXT,
            booking_date TEXT,
            grand_total REAL,
            payload_json TEXT,
            created_at TEXT
          )
        ''');

        await db.execute('''
          CREATE TABLE pending_locations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            latitude REAL,
            longitude REAL,
            accuracy REAL,
            speed REAL,
            recorded_at TEXT
          )
        ''');
      },
    );
    return _db!;
  }

  static Future<void> saveMasterData(List<dynamic> shops, List<dynamic> products) async {
    final db = await instance;
    await db.transaction((txn) async {
      await txn.delete('shops');
      for (final s in shops) {
        await txn.insert('shops', {
          'id': s['id'],
          'shop_name': s['shop_name'],
          'owner_name': s['owner_name'],
          'phone': s['phone'],
          'area': s['area'],
          'address': s['address'],
          'latitude': s['latitude'],
          'longitude': s['longitude'],
          'current_balance': s['current_balance'] ?? 0,
          'effective_discount': s['effective_discount'] ?? 0,
        });
      }

      await txn.delete('products');
      for (final p in products) {
        await txn.insert('products', {
          'id': p['id'],
          'item_name': p['item_name'],
          'item_code': p['item_code'],
          'category_name': p['category_name'],
          'unit_name': p['unit_name'],
          'price': p['price'] ?? 0,
          'available_stock': p['available_stock'] ?? 0,
          'variants_json': jsonEncode(p['variants'] ?? []),
        });
      }
    });
  }

  static Future<List<Map<String, dynamic>>> getShops() async {
    final db = await instance;
    return db.query('shops', orderBy: 'shop_name ASC');
  }

  static Future<List<Map<String, dynamic>>> getProducts() async {
    final db = await instance;
    return db.query('products', orderBy: 'item_name ASC');
  }

  static Future<void> queueBooking({
    required String clientUuid,
    required int customerId,
    required String shopName,
    required String paymentType,
    required String bookingDate,
    required double grandTotal,
    required Map<String, dynamic> payload,
  }) async {
    final db = await instance;
    await db.insert(
      'pending_bookings',
      {
        'client_uuid': clientUuid,
        'distributor_customer_id': customerId,
        'shop_name': shopName,
        'payment_type': paymentType,
        'booking_date': bookingDate,
        'grand_total': grandTotal,
        'payload_json': jsonEncode(payload),
        'created_at': DateTime.now().toIso8601String(),
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  static Future<List<Map<String, dynamic>>> getPendingBookings() async {
    final db = await instance;
    return db.query('pending_bookings', orderBy: 'created_at ASC');
  }

  static Future<void> deletePendingBooking(String clientUuid) async {
    final db = await instance;
    await db.delete('pending_bookings', where: 'client_uuid = ?', whereArgs: [clientUuid]);
  }

  static Future<void> queueLocation(Map<String, dynamic> loc) async {
    final db = await instance;
    await db.insert('pending_locations', loc);
  }

  static Future<List<Map<String, dynamic>>> getPendingLocations() async {
    final db = await instance;
    return db.query('pending_locations', orderBy: 'id ASC', limit: 150);
  }

  static Future<void> deletePendingLocations(List<int> ids) async {
    if (ids.isEmpty) return;
    final db = await instance;
    final placeholders = List.filled(ids.length, '?').join(',');
    await db.delete('pending_locations', where: 'id IN ($placeholders)', whereArgs: ids);
  }
}
